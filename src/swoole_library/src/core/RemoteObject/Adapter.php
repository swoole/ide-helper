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

/** @internal Adapters are registered locally. Never resolve a class name supplied by the peer. */
abstract class Adapter
{
    /** @var array<string, class-string<LocalProxy>> */
    private static array $proxies = [];

    private static array $targets = [];

    private static array $methods = [];

    private static array $iterators = [];

    public static function registerProxy(string $class, string $handler): void
    {
        self::$proxies[strtolower($class)] = $handler;
    }

    /** @return class-string<LocalProxy>|null */
    public static function proxy(string $class): ?string
    {
        return self::$proxies[strtolower(ltrim($class, '\\'))] ?? null;
    }

    /** @return class-string<self>|null */
    public static function forObject(mixed $object): ?string
    {
        return is_object($object) ? (self::$targets[$object::class] ?? null) : null;
    }

    /** @return class-string<self>|null */
    public static function forMethod(string $method): ?string
    {
        return self::$methods[strtolower($method)] ?? null;
    }

    public static function call(Client $client, int $id, string $method, array $args): array
    {
        $adapter = self::forMethod($method);
        $request = ['object' => $id, 'method' => $method];
        $request += $adapter === null ? ['args' => serialize($args)] : $adapter::encode($method, $args);
        $reply = $client->execute('/call_method', $request);
        if ($adapter !== null) {
            $adapter::decode($client, $reply);
        }
        return $reply;
    }

    /** @return class-string<self>|null */
    public static function forIterator(mixed $iterator, string $method): ?string
    {
        return is_object($iterator) ? (self::$iterators[$iterator::class][$method] ?? null) : null;
    }

    abstract public static function invoke(object $object, string $method, array $args, Context $context): array;

    abstract public static function iterate(object $iterator, Context $context): array;

    abstract protected static function encode(string $method, array $args): array;

    abstract protected static function decode(Client $client, array &$reply): void;

    protected static function register(string $target, array $methods, string $iterator, string $operation): void
    {
        self::$targets[$target] = static::class;
        foreach ($methods as $method) {
            self::$methods[strtolower($method)] = static::class;
        }
        self::$iterators[$iterator][$operation] = static::class;
    }
}
