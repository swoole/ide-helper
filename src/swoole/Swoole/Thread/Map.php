<?php

declare(strict_types=1);

namespace Swoole\Thread;

/**
 * A key-value map (an associative array) that can be shared and modified by multiple threads safely.
 *
 * Pass a Map object to a new \Swoole\Thread as one of its arguments to share it with the thread; all the threads
 * holding it then see and modify the same map. It's accessed like a regular PHP array, e.g., $map['key'] = 'value',
 * isset($map['key']), and count($map), with every access protected by an internal lock.
 *
 * Values are copied into memory shared by all the threads when they are stored, and copied back out when they are
 * read: integers, floats, strings, booleans, and NULL are stored as they are; arrays are turned into
 * \Swoole\Thread\ArrayList (for lists) or \Swoole\Thread\Map (for other arrays) objects; the other
 * \Swoole\Thread\* objects (e.g., \Swoole\Thread\Lock) are shared as they are; stream and socket resources/objects
 * are re-created in the reading thread from a duplicate of their file descriptor (a \Swoole\Thread\Error object is
 * read back instead when that fails); any other object is serialized when stored and unserialized when read, so it
 * must be serializable. Since Swoole 6.3.1, storing an array that contains itself (through a reference) throws a
 * \ValueError, and the values already stored are left unchanged.
 *
 * This class is available only when PHP is compiled with Zend Thread Safety (ZTS) enabled and Swoole is installed with
 * the "--enable-swoole-thread" configuration option.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @since 6.0.0
 */
final class Map implements \ArrayAccess, \Countable
{
    /**
     * Constructor. It can only be called once per object; calling it a second time throws an \Error.
     *
     * @param array|null $array Optional initial key-value pairs of the map.
     */
    public function __construct(?array $array = null)
    {
    }

    /**
     * Get the value stored under the given key, i.e., what reading `$map[$key]` returns.
     *
     * @param mixed $key Key of the entry (a string or an integer).
     * @return mixed The value stored under the given key, or NULL when the key doesn't exist.
     * @see \ArrayAccess::offsetGet()
     * @see https://www.php.net/manual/en/arrayaccess.offsetget.php
     * {@inheritDoc}
     */
    public function offsetGet(mixed $key): mixed
    {
    }

    /**
     * Check if the given key exists in the map, i.e., what `isset($map[$key])` returns.
     *
     * @param mixed $key Key to check for (a string or an integer).
     * @return bool TRUE if the key exists; otherwise FALSE.
     * @see \ArrayAccess::offsetExists()
     * @see https://www.php.net/manual/en/arrayaccess.offsetexists.php
     * {@inheritDoc}
     */
    public function offsetExists(mixed $key): bool
    {
    }

    /**
     * Store a value under the given key, i.e., what writing `$map[$key] = $value` does. Any value already stored
     * under the same key is replaced.
     *
     * @param mixed $key Key of the entry (a string or an integer).
     * @param mixed $value The value to store.
     * @see \ArrayAccess::offsetSet()
     * @see https://www.php.net/manual/en/arrayaccess.offsetset.php
     * {@inheritDoc}
     */
    public function offsetSet(mixed $key, mixed $value): void
    {
    }

    /**
     * Remove the entry stored under the given key, i.e., what `unset($map[$key])` does. Nothing happens when the
     * key doesn't exist.
     *
     * @param mixed $key Key of the entry to remove (a string or an integer).
     * @see \ArrayAccess::offsetUnset()
     * @see https://www.php.net/manual/en/arrayaccess.offsetunset.php
     * {@inheritDoc}
     */
    public function offsetUnset(mixed $key): void
    {
    }

    /**
     * Find the key of the first entry equal to the given value.
     *
     * Values are compared strictly, like the === operator, so 1 doesn't match "1" or 1.0. Only integers, floats,
     * strings, booleans, and NULL can match; an entry holding an array or an object never matches.
     *
     * @param mixed $value The value to search for.
     * @return mixed Key of the first matching entry (a string or an integer), or NULL when no entry matches.
     */
    public function find(mixed $value): mixed
    {
    }

    /**
     * Get the number of entries in the map, i.e., what `count($map)` returns.
     *
     * @return int Number of entries in the map.
     * @see \Countable::count()
     * @see https://www.php.net/manual/en/countable.count.php
     * {@inheritDoc}
     */
    public function count(): int
    {
    }

    /**
     * Atomically increase the numeric value stored under the given key.
     *
     * When the key doesn't exist yet, a new entry is created with $value as its initial value (a float if $value is a
     * float, or else $value converted to an integer).
     *
     * Since Swoole 6.3.0, when the value already stored there is neither an integer nor a float, the entry is left
     * unchanged and FALSE is returned; before Swoole 6.3.0, the stored value was treated as an integer anyway, which
     * corrupted it. When the stored value is an integer, $value is converted to an integer before it's applied (e.g.,
     * 1.5 counts as 1).
     *
     * @param mixed $key Key of the entry to update (a string or an integer).
     * @param mixed $value The amount to add. The default value is 1.
     * @return int|float|false The new value of the entry (an integer, or a float when the stored value is a float),
     *                         or FALSE (since Swoole 6.3.0) when the stored value isn't a number.
     */
    public function incr(mixed $key, mixed $value = 1): mixed
    {
    }

    /**
     * Atomically decrease the numeric value stored under the given key.
     *
     * When the key doesn't exist yet, a new entry is created with the negated amount (-$value) as its initial
     * value (a float if $value is a float, or else $value converted to an integer).
     *
     * Since Swoole 6.3.0, when the value already stored there is neither an integer nor a float, the entry is left
     * unchanged and FALSE is returned; before Swoole 6.3.0, the stored value was treated as an integer anyway, which
     * corrupted it. When the stored value is an integer, $value is converted to an integer before it's applied (e.g.,
     * 1.5 counts as 1).
     *
     * @param mixed $key Key of the entry to update (a string or an integer).
     * @param mixed $value The amount to subtract. The default value is 1.
     * @return int|float|false The new value of the entry (an integer, or a float when the stored value is a float),
     *                         or FALSE (since Swoole 6.3.0) when the stored value isn't a number.
     */
    public function decr(mixed $key, mixed $value = 1): mixed
    {
    }

    /**
     * Add a new entry to the map, only if the key doesn't exist yet.
     *
     * @param mixed $key Key of the new entry (a string or an integer).
     * @param mixed $value Value of the new entry.
     * @return bool TRUE if the entry was added; FALSE if the key already exists (the map is left unchanged).
     * @see \Swoole\Thread\Map::update()
     */
    public function add(mixed $key, mixed $value): bool
    {
    }

    /**
     * Update an existing entry of the map, only if the key already exists.
     *
     * @param mixed $key Key of the entry to update (a string or an integer).
     * @param mixed $value The new value of the entry.
     * @return bool TRUE if the entry was updated; FALSE if the key doesn't exist (the map is left unchanged).
     * @see \Swoole\Thread\Map::add()
     */
    public function update(mixed $key, mixed $value): bool
    {
    }

    /**
     * Remove all entries from the map.
     */
    public function clean(): void
    {
    }

    /**
     * Get all keys of the map.
     *
     * @return array All keys of the map, as a list.
     */
    public function keys(): array
    {
    }

    /**
     * Get all values of the map.
     *
     * @return array All values of the map, as a list (without the original keys).
     */
    public function values(): array
    {
    }

    /**
     * Get all entries of the map as a plain (non-shared) PHP array.
     *
     * @return array All key-value pairs of the map.
     */
    public function toArray(): array
    {
    }

    /**
     * Sort the map by value in ascending order, keeping each value's key (like PHP's asort()).
     *
     * Values are compared the way PHP compares them (e.g., numeric strings are compared as numbers). Only integers,
     * floats, strings, and NULL can be compared with each other, plus booleans with NULL or with the same boolean;
     * when the map holds values that can't be compared this way (e.g., arrays, objects, or booleans next to numbers
     * or strings), an \Error ("Unsupported operand types") is thrown.
     *
     * Before Swoole 6.3.2, comparing NULL with a string went wrong, so sorting a map that held both NULL and strings
     * could crash the process.
     *
     * @since 6.0.1
     * @pseudocode-included This is a built-in method in Swoole. The PHP code included inside this method is for explanation purpose only.
     */
    public function sort(): void
    {
        $array = $this->toArray();
        asort($array);
        $this->__construct($array);
    }
}
