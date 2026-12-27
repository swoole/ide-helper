<?php
/**
 * This file is part of Swoole.
 *
 * @link     https://www.swoole.com
 * @contact  team@swoole.com
 * @license  https://github.com/swoole/library/blob/master/LICENSE
 */

declare(strict_types=1);

namespace Swoole\MongoDB;

use MongoDB\BSON\Document;
use MongoDB\BSON\ObjectId;
use MongoDB\BulkWriteResult;
use MongoDB\DeleteResult;
use MongoDB\InsertManyResult;
use MongoDB\InsertOneResult;
use MongoDB\UpdateResult;
use Swoole\RemoteObject\LocalResult;

/** @internal Only immutable, zero-argument getters can be answered without the remote write result. */
final class WriteSnapshot implements LocalResult
{
    public const METHODS = ['insertone', 'insertmany', 'updateone', 'updatemany', 'replaceone', 'deleteone', 'deletemany', 'bulkwrite'];

    private const GETTERS = [
        InsertOneResult::class  => ['getInsertedId', 'getInsertedCount'],
        InsertManyResult::class => ['getInsertedIds', 'getInsertedCount'],
        UpdateResult::class     => ['getMatchedCount', 'getModifiedCount', 'getUpsertedCount', 'getUpsertedId'],
        DeleteResult::class     => ['getDeletedCount'],
        BulkWriteResult::class  => ['getInsertedIds', 'getInsertedCount', 'getMatchedCount', 'getModifiedCount', 'getDeletedCount', 'getUpsertedCount', 'getUpsertedIds'],
    ];

    private const MAX_IDS = 128;

    private const MAX_ID_BYTES = 65536;

    private array $decoded = [];

    public function __construct(private array $values)
    {
    }

    public static function capture(object $result): ?array
    {
        $methods = self::GETTERS[$result::class] ?? null;
        if ($methods === null) {
            return null;
        }
        try {
            $acknowledged = $result->isAcknowledged();
            $values       = ['isacknowledged' => $acknowledged];
            $remaining    = self::MAX_ID_BYTES;
            foreach ($methods as $method) {
                // The driver must raise its own exceptions for unacknowledged counts.
                if (!$acknowledged && $method !== 'getInsertedId' && $method !== 'getInsertedIds') {
                    continue;
                }
                $value = $result->{$method}();
                if ($value instanceof ObjectId) {
                    $value = ['oid' => (string) $value];
                } elseif (is_array($value) && str_ends_with($method, 'Ids')) {
                    $raw = self::encodeIds($value);
                    if ($raw === null || strlen($raw) > $remaining) {
                        continue;
                    }
                    $remaining -= strlen($raw);
                    $value = ['ids' => $raw];
                } elseif (is_string($value)) {
                    if (strlen($value) > $remaining) {
                        continue;
                    }
                    $remaining -= strlen($value);
                } elseif ($value !== null && !is_scalar($value)) {
                    // Compound and custom IDs retain their original remote representation.
                    continue;
                }
                $values[strtolower($method)] = $value;
            }
            return $values;
        } catch (\Throwable) {
            // A write has already happened. The original result remains accessible.
            return null;
        }
    }

    public function call(string $method, array $args, mixed &$result): bool
    {
        $key = strtolower($method);
        if ($args || !array_key_exists($key, $this->values)) {
            return false;
        }
        $value = $this->values[$key];
        if (is_array($value)) {
            // Reading counts must not materialize the list of inserted IDs.
            $value = $this->decoded[$key] ??= isset($value['oid'])
                ? new ObjectId($value['oid'])
                : Document::fromBSON($value['ids'])->toPHP(['root' => 'array']);
        }
        $result = $value;
        return true;
    }

    private static function encodeIds(array $ids): ?string
    {
        if (count($ids) > self::MAX_IDS) {
            return null;
        }
        foreach ($ids as $id) {
            // Compound and custom IDs must retain their original PHP representation.
            if (!is_scalar($id) && !$id instanceof ObjectId && $id !== null) {
                return null;
            }
        }
        return (string) Document::fromPHP($ids);
    }
}
