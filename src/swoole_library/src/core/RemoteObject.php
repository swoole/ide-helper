<?php
/**
 * This file is part of Swoole.
 *
 * @link     https://www.swoole.com
 * @contact  team@swoole.com
 * @license  https://github.com/swoole/library/blob/master/LICENSE
 */

declare(strict_types=1);

namespace Swoole;

use Swoole\RemoteObject\Adapter;
use Swoole\RemoteObject\Client;
use Swoole\RemoteObject\Exception;
use Swoole\RemoteObject\LocalIterator;
use Swoole\RemoteObject\LocalProxy;
use Swoole\RemoteObject\LocalResult;

class RemoteObject implements \ArrayAccess, \Stringable, \Iterator, \Countable
{
    private int $objectId = 0;

    private ?Client $client = null;

    private ?LocalResult $local = null;

    public function __construct(private int $coroutineId, private string $clientId, ?LocalProxy $proxy = null)
    {
        if ($proxy !== null) {
            $this->client = Client::getInstance($clientId);
            $this->local  = $proxy;
        }
    }

    public function __destruct()
    {
        // On the server side, this object will also be constructed,
        // but it is only used for data storage and serialization.
        // No remote calls are executed during destruction.
        // If the objectId is 0, it indicates that the object may have been a temporary object created by a function call
        // and does not need to be destructed.
        if ($this->client && $this->objectId > 0) {
            try {
                $this->client->release($this->objectId);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public function __clone(): void
    {
        $objectId = $this->getObjectId();
        // A failed clone must not release the original remote object during destruction.
        $this->local    = null;
        $this->objectId = 0;
        $rs             = $this->execute('/clone', ['object' => $objectId]);
        $this->objectId = intval($rs['object']);
    }

    /**
     * @throws Exception
     */
    public function __call(string $method, array $args)
    {
        if ($this->local !== null && $this->local->call($method, $args, $result)) {
            return $result;
        }
        $rs = Adapter::call($this->boundClient(), $this->getObjectId(), $method, $args);
        if (($rs['local'] ?? null) instanceof LocalResult && $rs['result'] instanceof self) {
            $rs['result']->local = $rs['local'];
        }
        return $rs['result'];
    }

    /**
     * @throws Exception
     */
    public function __get(string $property)
    {
        if ($this->local instanceof LocalProxy && $this->local->call('__get', [$property], $result)) {
            return $result;
        }
        $rs = $this->execute('/read_property', [
            'object'   => $this->getObjectId(),
            'property' => $property,
        ]);
        return $rs['property'];
    }

    public function __set(string $property, mixed $value)
    {
        $this->execute('/write_property', [
            'object'   => $this->getObjectId(),
            'property' => $property,
            'value'    => serialize($value),
        ]);
    }

    /**
     * Asks the server, so that isset(), empty() and ?? on a property of a remote object see the object on the server.
     *
     * @throws Exception
     */
    public function __isset(string $property): bool
    {
        $rs = $this->execute('/isset_property', [
            'object'   => $this->getObjectId(),
            'property' => $property,
        ]);
        return (bool) $rs['value'];
    }

    /**
     * @throws Exception
     */
    public function __unset(string $property): void
    {
        $this->execute('/unset_property', [
            'object'   => $this->getObjectId(),
            'property' => $property,
        ]);
    }

    public function __unserialize(array $data): void
    {
        $this->local       = null;
        $this->objectId    = $data['objectId'];
        $this->coroutineId = $data['coroutineId'];
        $this->clientId    = $data['clientId'];
        $this->client      = Client::getInstance($this->clientId);
    }

    public function __serialize(): array
    {
        return [
            'objectId'    => $this->getObjectId(),
            'coroutineId' => $this->coroutineId,
            'clientId'    => $this->clientId,
        ];
    }

    public function __toString(): string
    {
        $rs = $this->execute('/to_string', [
            'object' => $this->getObjectId(),
        ]);
        return (string) $rs['value'];
    }

    public function __invoke(mixed ...$args)
    {
        $rs = $this->execute('/call_method', [
            'object' => $this->getObjectId(),
            'method' => '__invoke',
            'args'   => serialize($args),
        ]);
        return $rs['result'];
    }

    public static function call(Client $client, string $fn, array $args)
    {
        $object         = new self(Coroutine::getCid(), $client->getId());
        $object->client = $client;
        $rs             = $object->execute('/call_function', [
            'function' => $fn,
            'args'     => serialize($args),
        ]);
        return $rs['result'];
    }

    public function getObjectId(): int
    {
        return $this->local instanceof LocalProxy ? $this->local->resolve()->getObjectId() : $this->objectId;
    }

    /**
     * @throws Exception
     */
    public static function create(Client $client, string $class, array $args): RemoteObject
    {
        $object         = new self(Coroutine::getCid(), $client->getId());
        $object->client = $client;
        $rs             = $object->execute('/new', [
            'class' => $class,
            'args'  => serialize($args),
        ]);
        $object->objectId = intval($rs['object']);
        $proxy            = Adapter::proxy($class);
        if ($proxy !== null) {
            return new self($object->coroutineId, $client->getId(), new $proxy($client, $object));
        }
        return $object;
    }

    /**
     * This method is only used on the server side.
     */
    public static function marshal(int $objectId, int $ownerCoroutineId, string $clientId): RemoteObject
    {
        $object             = new self($ownerCoroutineId, $clientId);
        $object->objectId   = $objectId;
        return $object;
    }

    public function offsetGet(mixed $offset): mixed
    {
        $rs = $this->execute('/offset_get', [
            'object' => $this->getObjectId(),
            'offset' => serialize($offset),
        ]);
        return $rs['value'];
    }

    /**
     * @throws Exception
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->execute('/offset_set', [
            'object' => $this->getObjectId(),
            'offset' => serialize($offset),
            'value'  => serialize($value),
        ]);
    }

    /**
     * @throws Exception
     */
    public function offsetUnset(mixed $offset): void
    {
        $this->execute('/offset_unset', [
            'object' => $this->getObjectId(),
            'offset' => serialize($offset),
        ]);
    }

    public function offsetExists(mixed $offset): bool
    {
        $rs = $this->execute('/offset_exists', [
            'object' => $this->getObjectId(),
            'offset' => serialize($offset),
        ]);
        return (bool) $rs['value'];
    }

    public function current(): mixed
    {
        return $this->iterate('current');
    }

    public function next(): void
    {
        $this->iterate('next');
    }

    public function key(): mixed
    {
        return $this->iterate('key');
    }

    public function valid(): bool
    {
        return $this->iterate('valid');
    }

    public function rewind(): void
    {
        $this->iterate('rewind');
    }

    public function count(): int
    {
        return $this->__call('count', []);
    }

    private function iterate(string $method): mixed
    {
        if ($this->local instanceof LocalIterator && $this->local->iterate($method, $result)) {
            return $result;
        }
        $rs = $this->execute('/iterate', [
            'object' => $this->getObjectId(),
            'method' => $method,
        ]);
        return $rs['result'];
    }

    private function execute(string $path, array $params = []): array
    {
        return $this->boundClient()->execute($path, $params);
    }

    private function boundClient(): Client
    {
        if (!$this->client) {
            throw new Exception('This remote object is not bound to a client, and cannot initiate remote calls');
        }
        return $this->client;
    }
}
