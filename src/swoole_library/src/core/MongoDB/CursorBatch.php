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
use MongoDB\Driver\Cursor;
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;
use MongoDB\Operation\Find;

/** @internal Read finite collection cursors on the worker. */
final class CursorBatch
{
    public const TYPE_MAP = ['array' => BSONArray::class, 'document' => BSONDocument::class, 'root' => BSONDocument::class];

    private const MAX_ROWS = 128;

    private const MAX_BYTES = 262144;

    public static function supports(string $method, array $args, array $options): bool
    {
        return match ($method) {
            'find'      => ($options['cursorType'] ?? Find::NON_TAILABLE) === Find::NON_TAILABLE,
            'aggregate' => self::finitePipeline($args['pipeline'] ?? $args[0] ?? []),
            default     => false,
        };
    }

    public static function read(Cursor $cursor, string $start, bool $all = false): array
    {
        if ($start === 'rewind') {
            // Keep the first read cheap and leave the cursor on the returned row.
            $cursor->setTypeMap(['root' => 'bson']);
            $cursor->rewind();
        } elseif ($start !== 'next' && $start !== 'current') {
            throw new \InvalidArgumentException('Invalid MongoDB batch position');
        }

        $rows  = [];
        $bytes = 0;
        $limit = !$all && $start === 'rewind' ? 1 : self::MAX_ROWS;
        try {
            while (count($rows) < $limit) {
                if ($start === 'next') {
                    $cursor->next();
                }
                if (!$cursor->valid()) {
                    return ['rows' => $rows, 'eof' => true];
                }
                $document = $cursor->current();
                if (!$document instanceof Document) {
                    throw new \UnexpectedValueException('Expected a raw BSON document');
                }
                $raw = (string) $document;
                $bytes += strlen($raw);
                // Keep an over-budget document on the cursor. A single large document travels alone.
                if ($rows && $bytes > self::MAX_BYTES) {
                    return ['rows' => $rows, 'pending' => true];
                }
                $rows[$cursor->key()] = $raw;
                if ($bytes >= self::MAX_BYTES) {
                    break;
                }
                $start = 'next';
            }
        } catch (\Throwable $e) {
            if (!$rows) {
                throw $e;
            }
            // A getMore failure belongs after the rows that were already read.
            return ['rows' => $rows, 'exception' => [
                'message' => $e->getMessage(), 'code' => $e->getCode(), 'class' => $e::class,
            ]];
        }
        return ['rows' => $rows];
    }

    private static function finitePipeline(mixed $pipeline): bool
    {
        if (!is_array($pipeline)) {
            return false;
        }
        $first = $pipeline[0] ?? [];
        return is_array($first) && !isset($first['$changeStream']);
    }
}
