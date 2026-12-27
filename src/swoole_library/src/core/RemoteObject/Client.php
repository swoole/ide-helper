<?php
/**
 * This file is part of Swoole.
 *
 * @link     https://www.swoole.com
 * @contact  team@swoole.com
 * @license  https://github.com/swoole/library/blob/master/LICENSE
 */

declare(strict_types=1);

namespace Swoole\RemoteObject;

use Swoole\Coroutine;
use Swoole\Coroutine\Channel;
use Swoole\Coroutine\Http\Client as HttpClient;
use Swoole\RemoteObject;
use Swoole\Timer;

class Client
{
    private const RELEASE_BATCH_SIZE = Context::RELEASE_BATCH_SIZE;

    // Amortize encoding and acknowledgement across several releases.
    private const MIN_ATTACHED_RELEASES = 8;

    private const RELEASE_DELAY_MS = 100;

    private bool $attachReleases = true;

    // Only use the raw format on the connection that advertised support for it.
    private ?\WeakReference $rawConnection = null;

    private ?\WeakReference $pinnedConnection = null;

    /** @var array<int, int> */
    private array $releaseQueue = [];

    private ?int $releaseTimer = null;

    /**
     * The live clients, keyed by client id.
     *
     * The references are weak on purpose. A RemoteObject holds a strong reference to the client it came
     * from, so a client stays reachable here for exactly as long as one of its remote objects is alive,
     * which is the lifetime RemoteObject::__destruct() needs to queue its release. A timer callback keeps
     * the client alive until pending releases have been sent.
     *
     * @var array<string, \WeakReference>
     */
    private static array $clients = [];

    private readonly HttpClient $client;

    /**
     * Serializes the remote calls made through this client.
     *
     * The HTTP connection underneath can only be driven by one coroutine at a time: a second coroutine using
     * it while a request is in flight is a fatal "Socket has already been bound to another coroutine". A client
     * is routinely shared, though: by a service object handling concurrent requests, and by every remote object
     * it created, whose destructor queues a release from whichever coroutine drops the last reference.
     */
    private readonly Channel $lock;

    /**
     * The coroutine currently holding the lock, if any.
     */
    private int $lockOwner = -1;

    // Not readonly, so that it has a default: __destruct() also runs on an instance built without the constructor.
    private string $id = '';

    private int $ownerCoroutineId;

    public function __construct(string $host = '127.0.0.1', int $port = Server::DEFAULT_PORT, array $options = [])
    {
        $this->id               = $this->genUuid();
        $this->client           = new HttpClient($host, $port);
        $this->lock             = new Channel(1);
        $this->ownerCoroutineId = Coroutine::getCid();

        $headers = [
            'client-id'    => $this->id,
            'coroutine-id' => $this->ownerCoroutineId,
        ];
        if (isset($options['api_key'])) {
            $headers['x-api-key'] = $options['api_key'];
        }
        $this->client->setHeaders($headers);

        // RemoteObject::__unserialize() looks the client up here by id to re-bind remote objects the server returns.
        self::$clients[$this->id] = \WeakReference::create($this);
    }

    public function __destruct()
    {
        // self::$clients only holds a weak reference, so its entry would outlive the client. Drop it here, but only
        // if it is this instance's own: one built without the constructor has no entry.
        if ((self::$clients[$this->id] ?? null)?->get() === $this) {
            unset(self::$clients[$this->id]);
        }
    }

    /**
     * A clone would share the id, the registry entry and the HTTP connection of the client it was made from.
     */
    private function __clone()
    {
    }

    public function create(string $class, mixed ...$args): RemoteObject
    {
        return RemoteObject::create($this, $class, $args);
    }

    public function call(string $fn, mixed ...$args): mixed
    {
        return RemoteObject::call($this, $fn, $args);
    }

    /**
     * @throws Exception
     */
    public static function getInstance(string $clientId): ?static
    {
        if (empty($clientId)) {
            throw new Exception('RemoteObject is not bound to a client');
        }
        $client = (self::$clients[$clientId] ?? null)?->get();
        if ($client === null) {
            // Drop a dead reference if one is ever found.
            unset(self::$clients[$clientId]);
            return null;
        }
        return $client instanceof static ? $client : null;
    }

    /** @internal A remote object belongs to the socket that created it, even after a reconnect. */
    public function connectionToken(): ?\WeakReference
    {
        if ($this->pinnedConnection !== null) {
            return $this->client->connected && $this->pinnedConnection->get() === $this->client->socket
                ? $this->pinnedConnection : null;
        }
        return $this->client->connected ? \WeakReference::create($this->client->socket) : null;
    }

    /** @internal Bind each new borrower to the same socket, starting after the first RPC. */
    public function pinConnection(): void
    {
        if ($this->pinnedConnection === null) {
            if (($this->client->headers[Context::PIN_HEADER] ?? null) !== '1') {
                throw new Exception('The RemoteObject server does not support connection pinning');
            }
            $this->pinnedConnection                            = $this->connectionToken() ?? throw new Exception('The remote object connection was lost');
            $this->client->requestHeaders[Context::PIN_HEADER] = '1';
        }
        $this->ownerCoroutineId                       = Coroutine::getCid();
        $this->client->requestHeaders['coroutine-id'] = $this->ownerCoroutineId;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function execute(string $path, array $array)
    {
        if ($this->pinnedConnection !== null && $this->ownerCoroutineId !== Coroutine::getCid()) {
            throw new Exception('The pinned connection belongs to another coroutine');
        }
        return $this->withLock(fn () => $this->request($path, $array));
    }

    public function release(int $objectId): void
    {
        if ($objectId <= 0 || ($this->pinnedConnection !== null && $this->connectionToken() === null)) {
            return;
        }
        $this->releaseQueue[$objectId] = $objectId;
        // A destructor may run inside request unserialization. It must not wait for its own lock.
        if (count($this->releaseQueue) >= self::RELEASE_BATCH_SIZE
            && $this->lockOwner !== Coroutine::getCid()) {
            $this->flushReleasedObjects();
        }
        if ($this->releaseQueue === [] || $this->releaseTimer !== null) {
            return;
        }
        $this->releaseTimer = Timer::after(self::RELEASE_DELAY_MS, function (): void {
            $this->releaseTimer = null;
            if ($this->releaseQueue === []) {
                return;
            }
            // Timer callbacks can run without a coroutine when enable_coroutine is disabled.
            if (Coroutine::getCid() === -1) {
                Coroutine::create($this->flushReleasedObjects(...));
            } else {
                $this->flushReleasedObjects();
            }
        });
    }

    public function ping(): bool
    {
        try {
            $this->execute('/ping', []);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function withLock(callable $callback): mixed
    {
        $cid = Coroutine::getCid();
        // Outside a coroutine both sides are -1. The call goes on to the lock below, where Channel::push() ends it
        // with the fatal error "API must be called in the coroutine".
        if ($cid !== -1 && $this->lockOwner === $cid) {
            // Only reachable from a destructor the garbage collector runs in the middle of a call of this same
            // coroutine. Waiting would be waiting for itself.
            throw new Exception('The remote object client is already in use by the current coroutine');
        }
        if (!$this->lock->push(true)) {
            // The wait was cancelled (Coroutine::cancel()) or the channel closed; the lock was never acquired, so
            // this coroutine must not run its call alongside the holder, nor release the holder's lock in finally.
            throw new Exception('Cancelled while waiting for the remote object client', $this->lock->errCode);
        }
        $this->lockOwner = $cid;
        try {
            return $callback();
        } finally {
            $this->lockOwner = -1;
            $this->lock->pop();
        }
    }

    private function flushReleasedObjects(): void
    {
        try {
            $this->withLock(fn () => $this->flushReleaseQueue());
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }
    }

    // Called with the HTTP connection locked. Detach the queue before the request can yield.
    private function flushReleaseQueue(): void
    {
        if ($this->releaseTimer !== null) {
            Timer::clear($this->releaseTimer);
            $this->releaseTimer = null;
        }
        if ($this->pinnedConnection !== null && $this->connectionToken() === null) {
            // The original server connection owns the remaining objects and releases them on close.
            $this->releaseQueue = [];
            return;
        }
        $objects            = $this->releaseQueue;
        $this->releaseQueue = [];
        foreach (array_chunk($objects, self::RELEASE_BATCH_SIZE, true) as $batch) {
            try {
                $this->request('/destroy_batch', ['objects' => serialize(array_values($batch))]);
            } catch (Exception $e) {
                // Retry on subsequent releases, without scheduling an endless loop on a broken connection.
                $this->releaseQueue = $objects + $this->releaseQueue;
                error_log($e->getMessage());
                return;
            }
            foreach ($batch as $objectId) {
                unset($objects[$objectId]);
            }
        }
    }

    private function request(string $path, array $array): array
    {
        if ($this->pinnedConnection !== null && $this->connectionToken() === null) {
            throw new Exception('The pinned remote object connection was lost');
        }
        // Snapshot under the connection lock. A destructor may enqueue more IDs while post() yields.
        $batch = [];
        if (count($this->releaseQueue) >= self::MIN_ATTACHED_RELEASES && $this->attachReleases
            && $path !== '/destroy_batch' && $path !== '/destroy') {
            $batch            = array_slice($this->releaseQueue, 0, self::RELEASE_BATCH_SIZE);
            $array['release'] = serialize($batch);
        }
        $body  = $array;
        $field = Context::rawField($array);
        if ($field !== null && $this->rawConnection !== null && $this->client->connected
            && $this->rawConnection->get() === $this->client->socket) {
            $path = Context::RAW_PREFIX . $path;
            $body = Context::encodeRawRequest($array, $field);
        }
        if (!$this->client->post($path, $body)) {
            throw new Exception($this->client->errMsg);
        }
        if (($this->client->headers[Context::RAW_HEADER] ?? null) === Context::RAW_PREFIX) {
            $this->rawConnection = $this->connectionToken();
        }
        // A malformed body is reported below as an exception, without an unserialize warning.
        $result = Context::decode($this->client->body);
        if (!is_array($result) || !array_key_exists('code', $result)) {
            throw new Exception('Malformed response from the remote object server');
        }
        if ($batch) {
            if (($result['released'] ?? false) === true) {
                foreach ($batch as $id) {
                    unset($this->releaseQueue[$id]);
                }
                unset($result['released']);
            } else {
                // Older servers ignore the extra field. Leave the timer and batch flush in charge.
                $this->attachReleases = false;
            }
        }
        if ($result['code'] != 0) {
            throw Exception::fromResponse($result);
        }
        return $result;
    }

    private function genUuid(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0F | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3F | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
