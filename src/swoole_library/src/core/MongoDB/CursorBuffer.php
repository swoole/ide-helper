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
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;
use Swoole\RemoteObject\Client;
use Swoole\RemoteObject\Exception;
use Swoole\RemoteObject\LocalIterator;

/** @internal The client owns at most one batch and decodes only the current document. */
final class CursorBuffer implements LocalIterator
{
    private array $rows = [];

    private mixed $current = null;

    private string $start = 'rewind';

    private bool $eof = false;

    private ?array $error = null;

    private bool $reading = false;

    private bool $failed = false;

    private bool $passthrough = false;

    public function __construct(private Client $client, private int $id, private array $typeMap)
    {
    }

    public static function supported(): bool
    {
        return class_exists(Document::class, false) && class_exists(BSONDocument::class) && class_exists(BSONArray::class);
    }

    public function call(string $method, array $args, mixed &$result): bool
    {
        if ($this->passthrough) {
            return false;
        }
        $name = strtolower($method);
        if ($name === 'toarray' && !$args) {
            $result = $this->toArray();
            return true;
        }
        if ($name === 'isdead' && !$args && $this->started()) {
            $result = !$this->read('valid');
            return true;
        }
        if ($name === 'settypemap') {
            if (!$this->started()) {
                // Keep the original cursor for mappings that require driver-side decoding.
                $map = $args['typemap'] ?? $args[0] ?? null;
                if (count($args) !== 1 || !is_array($map) || !RemoteCollection::supportsTypeMap($map)) {
                    $this->passthrough = true;
                    return false;
                }
            }
            $this->setTypeMap(...$args);
            $result = null;
            return true;
        }
        return false;
    }

    public function iterate(string $method, mixed &$result): bool
    {
        if ($this->passthrough) {
            return false;
        }
        if ($method !== 'rewind' && !$this->started()) {
            // A manual next() before rewind() has driver-specific semantics.
            if ($method === 'next') {
                $this->passthrough = true;
            }
            return false;
        }
        $result = $this->read($method);
        return true;
    }

    private function started(): bool
    {
        return $this->reading || $this->failed || $this->start !== 'rewind';
    }

    private function setTypeMap(array $typemap): void
    {
        // Once prefetch has started, the worker returns raw BSON regardless of the local type map.
        $raw           = current($this->rows);
        $doc           = $raw === false ? Document::fromPHP([]) : Document::fromBSON($raw);
        $value         = $doc->toPHP($typemap);
        $this->current = $raw === false ? null : $value;
        $this->typeMap = $typemap;
    }

    private function read(string $method): mixed
    {
        if ($this->reading) {
            throw new Exception('The MongoDB cursor is being read by another coroutine');
        }
        if ($this->failed && ($method === 'next' || $method === 'rewind')) {
            throw new Exception('Cannot continue a failed MongoDB cursor read');
        }
        switch ($method) {
            case 'current':
                if (key($this->rows) === null) {
                    return null;
                }
                return $this->current ??= Document::fromBSON(current($this->rows))->toPHP($this->typeMap);
            case 'key':
                return key($this->rows);
            case 'valid':
                return key($this->rows) !== null;
            case 'rewind':
                if ($this->started()) {
                    if (key($this->rows) === 0) {
                        return null;
                    }
                    // The driver decides whether the cursor is still rewindable. Keep our position on error.
                    $this->client->execute('/iterate', ['object' => $this->id, 'method' => 'rewind']);
                    return null;
                }
                break;
            case 'next':
                if ($this->eof && key($this->rows) === null) {
                    // Advancing an already exhausted cursor raises a driver exception.
                    $this->client->execute('/iterate', ['object' => $this->id, 'method' => 'next']);
                    return null;
                }
                $this->current = null;
                if (next($this->rows) !== false) {
                    return null;
                }
                $this->advanceBatch();
                return null;
        }

        $this->fetch();
        return null;
    }

    private function advanceBatch(): void
    {
        $this->rows = [];
        if ($this->error !== null) {
            throw Exception::fromResponse(['exception' => $this->error]);
        }
        if (!$this->eof) {
            $this->fetch();
        }
    }

    private function toArray(): array
    {
        if ($this->started()) {
            $this->read('rewind');
        } else {
            $this->fetch(true);
        }

        $documents = [];
        while (key($this->rows) !== null) {
            do {
                $documents[]   = $this->current ?? Document::fromBSON(current($this->rows))->toPHP($this->typeMap);
                $this->current = null;
            } while (next($this->rows) !== false);
            $this->advanceBatch();
        }
        return $documents;
    }

    private function fetch(bool $all = false): void
    {
        $this->reading = true;
        try {
            $reply = $this->client->execute('/iterate', [
                'object' => $this->id,
                'method' => 'bsonBatch',
                'start'  => $this->start,
                'all'    => (int) $all,
            ]);
        } catch (\Throwable $e) {
            // Cancellation or loss of the reply leaves the worker's position unknown. Never replay it.
            $this->failed = true;
            throw $e;
        } finally {
            $this->reading = false;
        }
        $this->rows  = $reply['rows'];
        $this->start = !empty($reply['pending']) ? 'current' : 'next';
        $this->eof   = $reply['eof'] ?? false;
        $this->error = $reply['exception'] ?? null;
    }
}
