<?php

declare(strict_types=1);

namespace Swoole\Thread;

/**
 * A list (a sequentially indexed array) that can be shared and modified by multiple threads safely.
 *
 * Pass an ArrayList object to a new \Swoole\Thread as one of its arguments to share it with the thread; all the
 * threads holding it then see and modify the same list. It's accessed like a regular PHP array, e.g., $list[] = 1,
 * $list[0], and count($list), with every access protected by an internal lock.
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
final class ArrayList implements \ArrayAccess, \Countable
{
    /**
     * Although Swoole declares this property (as a read-only property), it has never been assigned anywhere in the
     * Swoole source code since the class was added in Swoole 6.0.0, so it always holds its default value of 0.
     *
     * @readonly
     */
    public int $id = 0;

    /**
     * Constructor. It can only be called once per object; calling it a second time throws an \Error.
     *
     * @param array|null $array Optional initial values of the list. It must be a "list"-style array (with
     *                          consecutive integer keys starting from 0), otherwise an \Error is thrown.
     */
    public function __construct(?array $array = null)
    {
    }

    /**
     * Get the element stored at the given index, i.e., what reading `$list[$key]` returns.
     *
     * @param mixed $key Index of the element. It must be an integer (or a value convertible to one).
     * @return mixed The element stored at the given index.
     * @throws \Swoole\Exception When the index is out of range.
     * @see \ArrayAccess::offsetGet()
     * @see https://www.php.net/manual/en/arrayaccess.offsetget.php
     * {@inheritDoc}
     */
    public function offsetGet(mixed $key): mixed
    {
    }

    /**
     * Check if the given index exists in the list, i.e., what `isset($list[$key])` returns.
     *
     * @param mixed $key Index to check for. It must be an integer (or a value convertible to one).
     * @return bool TRUE if the index exists (i.e., it's between 0 and the size of the list minus one); otherwise
     *              FALSE.
     * @see \ArrayAccess::offsetExists()
     * @see https://www.php.net/manual/en/arrayaccess.offsetexists.php
     * {@inheritDoc}
     */
    public function offsetExists(mixed $key): bool
    {
    }

    /**
     * Store an element at the given index, i.e., what writing `$list[$key] = $value` (or `$list[] = $value`) does.
     *
     * @param mixed $key Index to store the element at. It must be an integer (or a value convertible to one) between
     *                   0 and the current size of the list; when it equals the size of the list (or NULL is given,
     *                   as in `$list[] = $value`), the element is appended to the end of the list. An index of -1
     *                   appends the element as well.
     * @param mixed $value The element to store.
     * @throws \Swoole\Exception When the index is out of range: greater than the current size of the list, or (since
     *                           Swoole 6.3.0) lower than -1. Before Swoole 6.3.0, an index lower than -1 wasn't
     *                           rejected.
     * @see \ArrayAccess::offsetSet()
     * @see https://www.php.net/manual/en/arrayaccess.offsetset.php
     * {@inheritDoc}
     */
    public function offsetSet(mixed $key, mixed $value): void
    {
    }

    /**
     * Remove the element at the given index, i.e., what `unset($list[$key])` does. The elements after it are shifted
     * down by one position, so the list stays a gapless, consecutively-indexed list.
     *
     * @param mixed $key Index of the element to remove. It must be an integer (or a value convertible to one). Since
     *                   Swoole 6.3.0, an index that doesn't exist in the list is silently ignored.
     * @see \ArrayAccess::offsetUnset()
     * @see https://www.php.net/manual/en/arrayaccess.offsetunset.php
     * {@inheritDoc}
     */
    public function offsetUnset(mixed $key): void
    {
    }

    /**
     * Find the first element equal to the given value.
     *
     * Values are compared strictly, like the === operator, so 1 doesn't match "1" or 1.0. Only integers, floats,
     * strings, booleans, and NULL can match; an element holding an array or an object never matches.
     *
     * @param mixed $value The value to search for.
     * @return int Index of the first matching element. Despite the declared return type, NULL is returned when no
     *             element matches.
     */
    public function find(mixed $value): int
    {
    }

    /**
     * Atomically increase the numeric value stored at the given index.
     *
     * When the index equals the current size of the list (or NULL is given as the index), a new element is appended
     * to the list with $value as its initial value (a float if $value is a float, or else $value converted to an
     * integer).
     *
     * Since Swoole 6.3.0, when the value already stored there is neither an integer nor a float, the element is left
     * unchanged and FALSE is returned; before Swoole 6.3.0, the stored value was treated as an integer anyway, which
     * corrupted it. When the stored value is an integer, $value is converted to an integer before it's applied (e.g.,
     * 1.5 counts as 1).
     *
     * @param mixed $key Index of the element to update.
     * @param mixed $value The amount to add. The default value is 1.
     * @return int|float|false The new value of the element (an integer, or a float when the stored value is a
     *                         float), or FALSE (since Swoole 6.3.0) when the stored value isn't a number.
     * @throws \Swoole\Exception When the index is out of range, i.e., lower than -1 (since Swoole 6.3.0) or greater
     *                           than the current size of the list (-1 and NULL append a new element).
     */
    public function incr(mixed $key, mixed $value = 1): mixed
    {
    }

    /**
     * Atomically decrease the numeric value stored at the given index.
     *
     * When the index equals the current size of the list (or NULL is given as the index), a new element is appended
     * to the list with the negated amount (-$value) as its initial value (a float if $value is a float, or else
     * $value converted to an integer).
     *
     * Since Swoole 6.3.0, when the value already stored there is neither an integer nor a float, the element is left
     * unchanged and FALSE is returned; before Swoole 6.3.0, the stored value was treated as an integer anyway, which
     * corrupted it. When the stored value is an integer, $value is converted to an integer before it's applied (e.g.,
     * 1.5 counts as 1).
     *
     * @param mixed $key Index of the element to update.
     * @param mixed $value The amount to subtract. The default value is 1.
     * @return int|float|false The new value of the element (an integer, or a float when the stored value is a
     *                         float), or FALSE (since Swoole 6.3.0) when the stored value isn't a number.
     * @throws \Swoole\Exception When the index is out of range, i.e., lower than -1 (since Swoole 6.3.0) or greater
     *                           than the current size of the list (-1 and NULL append a new element).
     */
    public function decr(mixed $key, mixed $value = 1): mixed
    {
    }

    /**
     * Remove all elements from the list.
     */
    public function clean(): void
    {
    }

    /**
     * Get the number of elements in the list, i.e., what `count($list)` returns.
     *
     * @return int Number of elements in the list.
     * @see \Countable::count()
     * @see https://www.php.net/manual/en/countable.count.php
     * {@inheritDoc}
     */
    public function count(): int
    {
    }

    /**
     * Get all elements of the list as a plain (non-shared) PHP array.
     *
     * @return array All elements of the list.
     */
    public function toArray(): array
    {
    }

    /**
     * Sort the list in ascending order, without maintaining index association (like PHP's sort()).
     *
     * Values are compared the way PHP compares them (e.g., numeric strings are compared as numbers). Only integers,
     * floats, strings, and NULL can be compared with each other, plus booleans with NULL or with the same boolean;
     * when the list holds values that can't be compared this way (e.g., arrays, objects, or booleans next to numbers
     * or strings), an \Error ("Unsupported operand types") is thrown.
     *
     * Before Swoole 6.3.2, comparing NULL with a string went wrong, so sorting a list that held both NULL and strings
     * could crash the process.
     *
     * @since 6.0.1
     * @pseudocode-included This is a built-in method in Swoole. The PHP code included inside this method is for explanation purpose only.
     */
    public function sort(): void
    {
        $array = $this->toArray();
        sort($array);
        $this->__construct($array);
    }
}
