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

use MongoDB\BSON\Binary;
use MongoDB\BSON\Decimal128;
use MongoDB\BSON\Document;
use MongoDB\BSON\Int64;
use MongoDB\BSON\MaxKey;
use MongoDB\BSON\MinKey;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;
use MongoDB\BSON\Timestamp;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;
use Swoole\RemoteObject;
use Swoole\RemoteObject\Exception;

/** @internal Keep type information separate so ordinary document keys never act as protocol markers. */
final class ValueCodec
{
    private const TYPES = [
        ObjectId::class, UTCDateTime::class, Binary::class, Decimal128::class, Int64::class,
        Timestamp::class, Regex::class, MinKey::class, MaxKey::class,
    ];

    /** @return array{array, array} Plain arguments and their sparse type tree. */
    public static function pack(array $values, int $depth = 0): array
    {
        if ($depth > 128) {
            throw new Exception('MongoDB value exceeds the maximum nesting depth');
        }
        $changes = $types = [];
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                [$value, $children] = self::pack($value, $depth + 1);
                if (!$children) {
                    continue;
                }
                $types[$key] = $children;
            } elseif (is_object($value) && !$value instanceof RemoteObject) {
                if (in_array($value::class, self::TYPES, true)) {
                    // Delegate binary subtypes, date precision and integer widths to the driver.
                    $types[$key] = 'bson';
                    $value       = (string) Document::fromPHP(['v' => $value]);
                } else {
                    $types[$key] = match ($value::class) {
                        BSONArray::class    => 'array',
                        BSONDocument::class => 'document',
                        \stdClass::class    => 'object',
                        default             => throw new Exception('Unsupported MongoDB value ' . $value::class),
                    };
                    $value = self::pack((array) $value, $depth + 1);
                }
            } else {
                continue;
            }
            $changes[$key] = $value;
        }
        // Copy only branches containing encoded values, without modifying caller references.
        return [$changes ? array_replace($values, $changes) : $values, $types];
    }

    public static function unpack(array $payload): array
    {
        if (!is_array($payload[0] ?? null) || !is_array($payload[1] ?? null) || count($payload) !== 2) {
            throw new Exception('Malformed MongoDB values');
        }
        [$values, $types] = $payload;
        foreach ($types as $key => $type) {
            if (!array_key_exists($key, $values)) {
                throw new Exception('Missing MongoDB value');
            }
            $value        = $values[$key];
            $values[$key] = match ($type) {
                'bson'     => self::decodeValue($value),
                'document' => new BSONDocument(self::unpack($value)),
                'array'    => new BSONArray(self::unpack($value)),
                'object'   => (object) self::unpack($value),
                default    => self::unpack([$value, $type]),
            };
        }
        return $values;
    }

    private static function decodeValue(string $raw): object
    {
        $value = Document::fromBSON($raw)->get('v');
        if (!is_object($value) || !in_array($value::class, self::TYPES, true)) {
            throw new Exception('Unexpected MongoDB value type');
        }
        return $value;
    }
}
