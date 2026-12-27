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

use Swoole\ConnectionPool;
use Swoole\Coroutine;
use Swoole\RemoteObject\Client as Transport;

/**
 * A bounded pool of independent MongoDB clients on the default RemoteObject server.
 * Create one pool per worker and share it between coroutines.
 */
final class ClientPool
{
    private readonly ConnectionPool $pool;

    /** @var array<int, ClientSlot> */
    private array $active = [];

    private bool $closed = false;

    public function __construct(int $size, ?string $uri = Client::DEFAULT_URI, array $uriOptions = [], array $driverOptions = [])
    {
        if (swoole_library_get_option('mongodb_remote_object_client') !== null) {
            throw new \InvalidArgumentException('MongoDB pooling requires independent RemoteObject connections');
        }
        // Reserve capacity without yielding. Establish the connection only after checkout.
        $this->pool = new ConnectionPool(static fn () => new ClientSlot($uri, $uriOptions, $driverOptions), $size);
    }

    /**
     * One coroutine owns one connection until it exits. Never share its remote handles with another coroutine.
     * The timeout applies only to the first checkout, in seconds. Nonpositive values wait indefinitely.
     */
    public function get(float $timeout = -1): Client
    {
        $cid = Coroutine::getCid();
        if ($cid === -1) {
            throw new \LogicException('MongoDB client pooling requires a coroutine');
        }
        if (isset($this->active[$cid])) {
            return $this->active[$cid]->current();
        }
        $slot = $this->pool->get($timeout);
        if ($slot === false) {
            if ($this->closed) {
                throw new \RuntimeException('Pool has been closed');
            }
            if (Coroutine::isCanceled()) {
                throw new \RuntimeException('Canceled while waiting for a MongoDB connection');
            }
            throw new \RuntimeException(sprintf('No connection is available from the pool within %g seconds', $timeout));
        }

        try {
            $client = $slot->checkout();
        } catch (\Throwable $e) {
            $this->pool->put($slot);
            throw $e;
        }
        $this->active[$cid] = $slot;
        Coroutine::defer(function () use ($cid, $slot): void {
            unset($this->active[$cid]);
            if (Coroutine::isCanceled() || $slot->failed) {
                $this->pool->discard($slot);
            } else {
                $this->pool->put($slot);
            }
        });
        return $client;
    }

    /**
     * Reuses the same client across nested and sequential calls, including sessions and cursors.
     * The connection is returned when the coroutine exits, even if the callback throws.
     *
     * @template T
     * @param callable(Client): T $callback
     * @return T
     */
    public function withClient(callable $callback, float $timeout = -1): mixed
    {
        $client = $this->get($timeout);
        try {
            return $callback($client);
        } catch (\Throwable $e) {
            $this->active[Coroutine::getCid()]->failed = true;
            throw $e;
        }
    }

    public function close(): void
    {
        $this->closed = true;
        $this->pool->close();
    }
}

/** @internal A socket can only be replaced between coroutine owners. */
final class ClientSlot
{
    public bool $failed = false;

    private ?Client $client = null;

    private ?Transport $transport = null;

    public function __construct(private ?string $uri, private array $uriOptions, private array $driverOptions)
    {
    }

    public function checkout(): Client
    {
        if ($this->client === null || $this->transport?->connectionToken() === null) {
            $transport = swoole_get_default_remote_object_client();
            $client    = new Client($this->uri, $this->uriOptions, $this->driverOptions, $transport);
            $transport->pinConnection();
            $this->client    = $client;
            $this->transport = $transport;
        } else {
            $this->transport->pinConnection();
        }
        return $this->client;
    }

    public function current(): Client
    {
        if ($this->client === null || $this->transport?->connectionToken() === null) {
            throw new \RuntimeException('The MongoDB connection bound to this coroutine was lost');
        }
        return $this->client;
    }
}
