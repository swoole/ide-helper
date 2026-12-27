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

use Swoole\Coroutine;
use Swoole\Coroutine\Channel;
use Swoole\Event;
use Swoole\RemoteObject;
use Swoole\RemoteObject\Client;
use Swoole\RemoteObject\Exception;
use Swoole\RemoteObject\LocalProxy;

/** @internal Only default selections are shared, never queries, sessions or cursors. */
final class SelectionCache implements LocalProxy
{
    private const MAX_DATABASES = 16;

    private const MAX_COLLECTIONS = 64;

    /** @var array<array-key, array{RemoteObject, self}> */
    private array $databases = [];

    /** @var array<string, array{RemoteObject, self}> */
    private array $collections = [];

    private ?\WeakReference $connection;

    private ?RemoteObject $target = null;

    private ?Channel $pending = null;

    public function __construct(
        private Client $client,
        private RemoteObject $root,
        private ?string $database = null,
        private ?string $collection = null,
    ) {
        $this->connection = $client->connectionToken();
    }

    public function resolve(): RemoteObject
    {
        $this->checkConnection();
        if ($this->database === null) {
            return $this->root;
        }
        if ($this->target !== null) {
            return $this->target;
        }
        if ($this->pending !== null) {
            $pending = $this->pending;
            $pending->pop();
            if ($pending->errCode === SWOOLE_CHANNEL_CANCELED) {
                throw new Exception('Cancelled while waiting for MongoDB selection', SWOOLE_CHANNEL_CANCELED);
            }
            $this->checkConnection();
            return $this->target ?? throw new Exception('Concurrent MongoDB selection failed');
        }

        // Only the first coroutine selects a handle. Wake all waiters, including on failure.
        $this->pending = new Channel(1);
        try {
            $selected = $this->collection === null
                ? $this->root->selectDatabase($this->database)
                : $this->root->selectCollection($this->database, $this->collection);
            $this->checkConnection();
            return $this->target = $selected;
        } finally {
            $pending       = $this->pending;
            $this->pending = null;
            $pending->close();
        }
    }

    public function call(string $method, array $args, mixed &$result): bool
    {
        if ($this->collection !== null) {
            return false;
        }
        $name = strtolower($method);
        $root = $this->database === null;
        if ($name === '__get') {
            $db         = $this->database ?? $args[0];
            $collection = $root ? null : $args[0];
        } elseif ($root && ($name === 'selectdatabase' || $name === 'getdatabase')) {
            if (!self::defaultOptions($args, 1)) {
                return false;
            }
            $db         = $args[0] ?? $args['databaseName'] ?? null;
            $collection = null;
        } elseif ($name === 'selectcollection' || $name === 'getcollection') {
            if (!self::defaultOptions($args, $root ? 2 : 1)) {
                return false;
            }
            $db         = $this->database ?? $args[0] ?? $args['databaseName'] ?? null;
            $collection = $args[$root ? 1 : 0] ?? $args['collectionName'] ?? null;
            if (!is_string($collection)) {
                return false;
            }
        } else {
            return false;
        }

        // Invalid arguments still go to the driver, including invalid magic property names.
        if (!is_string($db) || $db === '' || str_contains($db, "\0") || str_contains($db, '.')
            || ($collection !== null && ($collection === '' || str_contains($collection, "\0")))) {
            return false;
        }
        $this->checkConnection();
        $result = $this->select($db, $collection, $name === '__get');
        if ($name !== '__get') {
            // Explicit selection remains eager. Only magic property access needs to avoid yielding.
            $result->getObjectId();
        }
        return true;
    }

    private static function defaultOptions(array $args, int $required): bool
    {
        return count($args) === $required
            || (count($args) === $required + 1 && ($args[$required] ?? $args['options'] ?? null) === []);
    }

    private function select(string $db, ?string $collection, bool $property): RemoteObject
    {
        if ($collection === null) {
            $items = &$this->databases;
            $key   = $db;
            $limit = self::MAX_DATABASES;
        } else {
            $items = &$this->collections;
            $key   = $db . "\0" . $collection;
            $limit = self::MAX_COLLECTIONS;
        }
        if (isset($items[$key])) {
            $entry = $items[$key];
            unset($items[$key]);
        } else {
            // Never suspend inside __get. PHP guards recursive property reads across coroutines.
            $child = new self($this->client, $this->root, $db, $collection);
            if ($collection === null) {
                $child->collections = &$this->collections;
            }
            $entry = [new RemoteObject(Coroutine::getCid(), $this->client->getId(), $child), $child];
        }
        $items[$key] = $entry;
        if (count($items) > $limit) {
            $oldest = array_key_first($items);
            if ($property && ($target = $items[$oldest][1]->target) !== null) {
                // The last reference can trigger a synchronous release RPC. Drop it outside __get.
                Event::defer(static fn () => $target);
            }
            unset($items[$oldest]);
        }
        return $entry[0];
    }

    private function checkConnection(): void
    {
        $socket = $this->connection?->get();
        if ($socket === null || $socket !== $this->client->connectionToken()?->get()) {
            $this->databases = $this->collections = [];
            throw new Exception('The remote MongoDB connection has changed, create a new MongoDB client');
        }
    }
}
