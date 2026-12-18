<?php

declare(strict_types=1);

namespace Swoole;

/**
 * Swoole Table is a fixed-size hash table (a key-value store) stored in shared memory.
 *   - Rows are stored in shared memory (allocated through mmap() when method \Swoole\Table::create() is called), thus
 *     a table is shared between the process creating it and all the child processes forked afterwards.
 *   - Memory used by a table is not limited by the PHP ini setting "memory_limit".
 *   - Every row has a spin lock in its header, but only the lock of the row sitting in a main slot is ever used: it
 *     guards that slot together with all the rows chained to it in its hash conflict list. Methods
 *     \Swoole\Table::set(), \Swoole\Table::add(), \Swoole\Table::update(), \Swoole\Table::cmpset(),
 *     \Swoole\Table::get(), \Swoole\Table::getdel(), \Swoole\Table::del(), \Swoole\Table::delete(),
 *     \Swoole\Table::cmpdel(), \Swoole\Table::exists(), \Swoole\Table::exist(), \Swoole\Table::incr(), and
 *     \Swoole\Table::decr(), as well as the traversal methods \Swoole\Table::rewind() and \Swoole\Table::next(), take that lock automatically. i.e.,
 *     the table is not lock-free, but locking is fine-grained and handled internally, thus no manual locking is
 *     needed. Method \Swoole\Table::count() doesn't take it: it reads the atomic row counter directly. Methods
 *     \Swoole\Table::current(), \Swoole\Table::key(), and \Swoole\Table::valid() don't take it either: they read
 *     from the private copy of the row that \Swoole\Table::rewind() / \Swoole\Table::next() made.
 *   - Rows can be traversed using foreach (interface \Iterator), and counted using function \count() (interface
 *     \Countable).
 *   - Objects of this class can't be passed to a thread (\Swoole\Thread). A value passed to a thread is either one of
 *     the types Swoole transfers natively (scalars, arrays, sockets, and the \Swoole\Thread\* resource objects) or an
 *     object that gets serialized, and objects of this class are not serializable. To share data between threads, use
 *     \Swoole\Thread\Map, \Swoole\Thread\ArrayList, or \Swoole\Thread\Queue instead.
 *
 * Notes:
 *    - Since Swoole 6.3.2, deleting the row a traversal is currently on (e.g., the key of the current foreach loop
 *      iteration) is safe: the traversal goes on with the next row. Deleting several rows of the same hash conflict
 *      list between two steps of a traversal can still make it skip rows, though. Before 6.3.2, deleting any row of a
 *      hash conflict list while traversing the table could make the traversal skip rows or return outdated data,
 *      since deleting a row moves the rows after it in the list one position forward.
 *
 * History Changes:
 *
 * 1. In Swoole 5.0.0, class \Swoole\Table no longer implements interface \ArrayAccess. Following methods
 *    have been removed from Swoole 5.0.0:
 *    * \Swoole\Table::offsetExists()
 *    * \Swoole\Table::offsetGet()
 *    * \Swoole\Table::offsetSet()
 *    * \Swoole\Table::offsetUnset()
 *
 * This class is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @template TRow
 * @implements \Iterator<string, TRow>
 */
class Table implements \Iterator, \Countable
{
    /**
     * Column type for storing integers.
     *
     * @see \Swoole\Table::column()
     */
    public const TYPE_INT = 1;

    /**
     * Column type for storing floating-point numbers.
     *
     * @see \Swoole\Table::column()
     */
    public const TYPE_FLOAT = 2;

    /**
     * Column type for storing strings.
     *
     * @see \Swoole\Table::column()
     */
    public const TYPE_STRING = 3;

    /**
     * Maximum number of rows in the table.
     *
     * This property is NULL when the object is created; it is initialized when the table is created,
     * i.e., when method Table::create() is called successfully. Once initialized, this property never changes, even
     * after the table is destroyed (via method \Swoole\Table::destroy()).
     *
     * This property doesn't always contain the same value as the return value of method \Swoole\Table::getSize().
     * The two values are of the same only after the table is created but before it's destroyed. i.e., the two values
     * are of the same only between the calls of method \Swoole\Table::create() and method \Swoole\Table::destroy().
     *
     * @readonly
     * @see \Swoole\Table::create()
     * @see \Swoole\Table::getSize()
     */
    public ?int $size = null;

    /**
     * Memory allocated (in bytes) for the table.
     *
     * This property is NULL when the object is created; it is initialized when the table is created,
     * i.e., when method Table::create() is called successfully. Once initialized, this property never changes, even
     * after the table is destroyed (via method \Swoole\Table::destroy()).
     *
     * This property doesn't always contain the same value as the return value of method \Swoole\Table::getMemorySize().
     * The two values are of the same only after the table is created but before it's destroyed. i.e., the two values
     * are of the same only between the calls of method \Swoole\Table::create() and method \Swoole\Table::destroy().
     *
     * Note that the value doesn't cover the whole memory block allocated for the table; please check method
     * \Swoole\Table::getMemorySize() for exactly which part of the block it covers.
     *
     * @readonly
     * @see \Swoole\Table::create()
     * @see \Swoole\Table::getMemorySize()
     */
    public ?int $memorySize = null;

    /**
     * A table is built on top of shared memory and can't be resized once created, thus its capacity has to be
     * determined before the table is created.
     *
     * Capacity:
     *   - Parameter $table_size is truncated to an unsigned 32-bit integer and then rounded up to the nearest power
     *     of 2 (e.g., 1000 is rounded up to 1024). The minimum value is 64, and the maximum value is 2147483648
     *     (2^31).
     *   - Besides the $table_size main slots, ($table_size * $conflict_proportion) extra slots are reserved to hold
     *     rows whose keys are hashed to occupied slots. Once these extra slots are used up, method
     *     \Swoole\Table::set() fails with warning "failed to set('...'), unable to allocate memory" and returns FALSE
     *     (methods \Swoole\Table::incr() and \Swoole\Table::decr() fail with warning "unable to allocate memory" in
     *     the same situation). When that happens, the table has to be recreated with a larger $table_size and/or a
     *     larger $conflict_proportion.
     *   - Because keys are not distributed evenly over the main slots, the extra slots start being consumed long
     *     before all the main slots are taken; with the default $conflict_proportion, a table normally can't hold as
     *     many as $table_size rows.
     *
     * Memory usage: the amount of shared memory allocated for a table (in bytes) is
     *
     *     rows     = $table_size * (1 + $conflict_proportion)
     *     row_size = size of the row header + total size of all the columns
     *                // the row header holds a spin lock, the PID of the process holding the lock, an "active" flag,
     *                // the key length, a pointer to the next row in the conflict list, and a fixed 64-byte key
     *                // buffer; see method \Swoole\Table::column() for how a column contributes to its total size
     *     memory   = rows * row_size                          // the rows themselves
     *                + $table_size * (size of a pointer)      // index of the main slots
     *                + size of the memory pool header + (rows - $table_size) * (size of a memory pool slice header)
     *
     * @param int $table_size Maximum number of rows in the table. The value is rounded up to the nearest power of 2,
     *                        with 64 as the minimum and 2147483648 as the maximum.
     * @param float $conflict_proportion Proportion of extra rows reserved for hash conflicts. Values smaller than 0.2
     *                                   are treated as 0.2, and values greater than 1.0 are treated as 1.0.
     * @throws \Error When the constructor is called more than once on the same object.
     * @throws \Swoole\Exception When failed to allocate memory for the table object.
     */
    public function __construct(int $table_size, float $conflict_proportion = 0.2)
    {
    }

    /**
     * Add a column in the table.
     *
     * This method must be called before method \Swoole\Table::create() is called; otherwise, a warning "unable to add
     * column after table has been created" is triggered and FALSE is returned.
     *
     * @param string $name Column name. Since Swoole 6.3.0, a name that is already taken by another column triggers a
     *                     warning "column[...] already exists" and FALSE is returned.
     * @param int $type Must be one of the following constants: Table::TYPE_INT, Table::TYPE_FLOAT, or
     *                  Table::TYPE_STRING; any other value triggers a warning "unknown column type" and FALSE is
     *                  returned. A column of type Table::TYPE_INT takes sizeof(long) bytes in a row (8 bytes on the
     *                  64-bit platforms Swoole targets, 4 bytes on 32-bit ones), and a column of type
     *                  Table::TYPE_FLOAT takes sizeof(double) bytes, i.e., 8 bytes.
     * @param int $size Maximum length of the string (in bytes).
     *                  - This parameter is ignored for other types.
     *                  - When specified for string types, it must be greater than 0; otherwise, a warning "the length
     *                  of string type values has to be more than zero" is triggered and FALSE is returned.
     *                  - The value is rounded up to a multiple of the size of an unsigned long (8 bytes on 64-bit
     *                  platforms), e.g., a column defined with a size of 5 can hold strings of up to 8 bytes.
     *                  - A string column takes the rounded up size plus 4 bytes in a row, the extra 4 bytes being
     *                  used to store the length of the string.
     * @return bool Returns TRUE on success, or FALSE on failure.
     * @see \Swoole\Table::create()
     */
    public function column(string $name, int $type, int $size = 0): bool
    {
    }

    /**
     * Allocate memory for the table and create it.
     *
     * A fatal run-time error "unable to allocate memory" will be triggered if failed to allocate memory for the
     * table, or if the table has been created already.
     *
     * After the table is created, memory usage can be retrieved via property \Swoole\Table::$memorySize.
     *
     * Notes on the order of the method calls:
     *   - Data access methods (\Swoole\Table::set(), \Swoole\Table::get(), \Swoole\Table::del(), etc.) can't be used
     *     before the table is created; using them triggers a fatal run-time error "table is not created or has been
     *     destroyed".
     *   - No column can be added (via method \Swoole\Table::column()) once the table is created.
     *   - A table is stored in the shared memory allocated by this method, thus this method must be called before any
     *     child process is forked; otherwise, the child processes access their own copies of the table instead of a
     *     shared one. When a table is used in a server, this method must be called before method
     *     \Swoole\Server::start() is called.
     *
     * @return bool Returns TRUE on success.
     * @see \Swoole\Table::column()
     * @see \Swoole\Table::$memorySize
     * @see \swoole_table() A helper method to easily initialize and create \Swoole\Table objects.
     */
    public function create(): bool
    {
    }

    /**
     * Destroy the table.
     *
     * It will free all memory allocated for the table, although the Table object itself still exists. After calling
     * this method, the Table object should not be used anymore.
     *
     * After the table is destroyed,
     *   - property $size and $memorySize still contain the same values of the table before it's destroyed (this
     *     method frees the shared memory and detaches the underlying table from the object, but it doesn't touch the
     *     two properties).
     *   - method \Swoole\Table::getSize() and \Swoole\Table::getMemorySize() return 0, method
     *     \Swoole\Table::count() returns 0, and method \Swoole\Table::stats() returns FALSE, since all of them fall
     *     back to these values once no table is attached to the object anymore.
     *
     * Calling this method on a table that hasn't been created yet triggers a fatal run-time error "table is not
     * created or has been destroyed". Calling it again on a destroyed table throws a \Swoole\Error with message
     * "must call constructor first", which is printed as a fatal error and terminates the process (i.e., it can't be
     * caught).
     *
     * Since Swoole 6.3.0, calling this method while the table is still converting the values passed to one of its
     * methods (e.g., from the __toString() method of an object passed as a column value to method
     * \Swoole\Table::set()) throws an \Error, and the table is kept.
     *
     * @return bool returns TRUE all the time
     * @throws \Error When the table is still converting the values passed to one of its methods (since Swoole 6.3.0).
     */
    public function destroy(): bool
    {
    }

    /**
     * Add a new row to the table, or update an existing one.
     *
     *   - Rows are identified by their keys: setting an existing key updates the row instead of adding a new one.
     *   - When a new row is added, columns missing from $value (or having a NULL value in it) are initialized to 0
     *     for numeric columns, and to an empty string for string columns. When an existing row is updated, only the
     *     columns present in $value are updated; elements of $value not matching any column name are ignored.
     *   - A key must be 1 to 63 bytes long. Since Swoole 6.3.0, an empty key, or a longer one, makes this method (and
     *     every other method of this class taking a key) return FALSE with a warning ("key must not be empty" or "key
     *     length exceeds the limit of 63 bytes"), without touching the table. Before 6.3.0, a longer key triggered a
     *     warning "key[...] is too long" and only its first 63 bytes were used, so two keys sharing the same first 63
     *     bytes ended up in the same row.
     *   - A string value longer than the size of its column is truncated, and a warning "string value is too long" is
     *     triggered. Note that column sizes are rounded up to a multiple of 8 bytes: given a column defined as
     *     $table->column('str_value', Table::TYPE_STRING, 5), setting the value 'world 123456789' on it stores
     *     'world 12' (8 bytes), not 'world' (5 bytes).
     *   - This method returns FALSE with a warning "failed to set('...'), unable to allocate memory" when a new row
     *     has to be appended to a hash conflict list but the memory reserved for hash conflicts is used up (see the
     *     $conflict_proportion parameter of the constructor).
     *
     * Row level locking is in effect automatically when using this method, thus there is no need to use locks manually.
     * Same for method \Swoole\Table::get() and \Swoole\Table::del().
     *
     * To add a row only when the key doesn't exist yet, or to update one only when it does, use method
     * \Swoole\Table::add() or \Swoole\Table::update() instead (since Swoole 6.3.0).
     *
     * @param string $key The key of the row (1 to 63 bytes). If the key already exists, the existing row will be
     *                    updated.
     * @param array $value The value of the row. The keys of the array must be the same as the column names.
     * @return bool TRUE on success, FALSE on failure.
     * @see \Swoole\Table::__construct()
     * @see \Swoole\Table::add()
     * @see \Swoole\Table::update()
     * @see \Swoole\Table::cmpset()
     */
    public function set(string $key, array $value): bool
    {
    }

    /**
     * Add a new row to the table, only if no row with the same key exists yet.
     *
     * The check and the insertion happen in one step, under the lock of the row, so when several processes try to add
     * the same key at the same time, exactly one of them succeeds. Columns missing from $values are initialized to 0
     * for numeric columns, and to an empty string for string columns; elements of $values not matching any column name
     * are ignored. Values are converted and truncated the same way as in method \Swoole\Table::set().
     *
     * This method returns FALSE with a warning "failed to add('...'), unable to allocate memory" when the row has to be
     * appended to a hash conflict list but the memory reserved for hash conflicts is used up (see the
     * $conflict_proportion parameter of the constructor).
     *
     * @param string $key The key of the row (1 to 63 bytes).
     * @param array $values The values of the row, keyed by column name.
     * @return bool TRUE if the row was added; FALSE if a row with the same key already exists, or on failure.
     * @see \Swoole\Table::set()
     * @see \Swoole\Table::update()
     * @since 6.3.0
     */
    public function add(string $key, array $values): bool
    {
    }

    /**
     * Update an existing row of the table, only if it exists.
     *
     * Unlike method \Swoole\Table::set(), this method never adds a new row. Only the columns present in $values are
     * updated; elements of $values not matching any column name are ignored. Values are converted and truncated the
     * same way as in method \Swoole\Table::set().
     *
     * @param string $key The key of the row (1 to 63 bytes).
     * @param array $values The new values, keyed by column name.
     * @return bool TRUE if the row was updated; FALSE if no row with the key exists, or on failure.
     * @see \Swoole\Table::set()
     * @see \Swoole\Table::add()
     * @see \Swoole\Table::cmpset()
     * @since 6.3.0
     */
    public function update(string $key, array $values): bool
    {
    }

    /**
     * Update an existing row of the table, only if some of its columns currently hold the values expected
     * ("compare and set").
     *
     * The comparison and the update happen in one step, under the lock of the row, so no other process can change the
     * row in between. This makes it possible to update a row safely from several processes without a lock of your own,
     * e.g.,
     * ```php
     * do {
     *     $row = $table->get('counter');
     * } while (!$table->cmpset('counter', ['value' => $row['value']], ['value' => $row['value'] * 2]));
     * ```
     *
     * Only the columns listed in $expected are compared, each one exactly: numbers must be equal (integer columns
     * compare the integer value, float columns the float value), and strings must be equal byte for byte. Only the
     * columns present in $values are then updated.
     *
     * @param string $key The key of the row (1 to 63 bytes).
     * @param array $expected The values the row must currently hold, keyed by column name. It must not be empty, and
     *                        each key must be the name of an existing column; otherwise a warning is triggered and
     *                        FALSE is returned.
     * @param array $values The new values, keyed by column name.
     * @return bool TRUE if the row was updated; FALSE if no row with the key exists, if the row doesn't hold the values
     *              expected, or on failure.
     * @see \Swoole\Table::update()
     * @see \Swoole\Table::cmpdel()
     * @since 6.3.0
     */
    public function cmpset(string $key, array $expected, array $values): bool
    {
    }

    /**
     * Get a row from the table, or a single column of a row.
     *
     * Row level locking is in effect automatically when using this method, thus there is no need to use locks here
     * manually. Same for method \Swoole\Table::set() and \Swoole\Table::del().
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @param string|null $field The name of the column.
     * @return array|string|float|int|false The return value could be one of the following:
     *                                      - boolean false if the key doesn't exist, or if $field is given but
     *                                      doesn't match any column.
     *                                      - the value of the column (a string, float, or integer, depending on the
     *                                      type of the column) if $field is specified.
     *                                      - an array of all columns if $field is not specified.
     * @see \Swoole\Table::getdel()
     */
    public function get(string $key, ?string $field = null): array|string|float|int|false
    {
    }

    /**
     * Get a row from the table, or a single column of a row, and delete the row ("get and delete").
     *
     * Reading the row and deleting it happen in one step, under the lock of the row, so when several processes call
     * this method on the same key at the same time, exactly one of them gets the row. Note that the whole row is
     * deleted even when only one column is asked for through $field.
     *
     * Deleting a row with this method while traversing the table works the same way as with method
     * \Swoole\Table::del(); please check that method for details.
     *
     * @param string $key The key of the row (1 to 63 bytes).
     * @param string|null $field The name of the column to return. When it doesn't match any column, FALSE is returned
     *                           and the row is not deleted.
     * @return array|string|float|int|false The return value could be one of the following:
     *                                      - boolean false if the key doesn't exist, or if $field is given but
     *                                      doesn't match any column. Nothing is deleted then.
     *                                      - the value of the column (a string, float, or integer, depending on the
     *                                      type of the column) if $field is specified.
     *                                      - an array of all columns if $field is not specified.
     * @see \Swoole\Table::get()
     * @see \Swoole\Table::del()
     * @since 6.3.0
     */
    public function getdel(string $key, ?string $field = null): array|string|float|int|false
    {
    }

    /**
     * Count the number of rows in the table.
     *
     * When constant COUNT_NORMAL (0, the default) is passed as the mode, the number of rows is returned; any other
     * value (e.g., constant COUNT_RECURSIVE) makes the method return the number of rows multiplied by the number of
     * columns, mimicking how PHP function \count() treats two-dimensional arrays. Note that PHP function \count()
     * always calls this method without arguments, i.e., \count($table, COUNT_RECURSIVE) still returns the number of
     * rows only.
     *
     * The signature of this method changed in Swoole 6.3.1. The method accepted the optional mode argument before
     * 6.3.1 as well, but didn't declare it (so it couldn't be passed as a named argument):
     *   - before: public function count(): int
     *   - now:    public function count(int $mode = 0): int
     *
     * @param int $mode Either constant COUNT_NORMAL (0, the default) or any other value, such as constant
     *                  COUNT_RECURSIVE; see above.
     * @return int Number of rows currently stored in the table. If the table hasn't been created yet or has been
     *             destroyed, 0 is returned.
     * @see \Countable::count()
     * @see https://www.php.net/manual/en/countable.count.php
     * {@inheritDoc}
     */
    public function count(int $mode = 0): int
    {
    }

    /**
     * Delete a row from the table.
     *
     * Row level locking is in effect automatically when using this method, thus there is no need to use locks here
     * manually. Same for method \Swoole\Table::set() and \Swoole\Table::get().
     *
     * Since Swoole 6.3.2, it's safe to call this method on the row a traversal of the table is currently on: the
     * traversal goes on with the next row. Deleting several rows of the same hash conflict list between two steps of a
     * traversal can still make it skip rows. Before 6.3.2, deleting any row of a hash conflict list while traversing the
     * table could make the traversal skip rows or return outdated data.
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @return bool Returns TRUE on success, FALSE if the key doesn't exist.
     * @alias This method has an alias of \Swoole\Table::delete().
     * @see \Swoole\Table::delete()
     * @see \Swoole\Table::cmpdel()
     * @see \Swoole\Table::getdel()
     */
    public function del(string $key): bool
    {
    }

    /**
     * Delete a row from the table.
     *
     * This method is an alias of method \Swoole\Table::del(); please check that method for details, including what
     * happens when rows are deleted while traversing the table.
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @return bool Returns TRUE on success, FALSE if the key doesn't exist.
     * @alias Alias of method \Swoole\Table::del().
     * @see \Swoole\Table::del()
     */
    public function delete(string $key): bool
    {
    }

    /**
     * Delete a row from the table, only if some of its columns currently hold the values expected ("compare and
     * delete").
     *
     * The comparison and the deletion happen in one step, under the lock of the row, so no other process can change the
     * row in between. Only the columns listed in $expected are compared, the same way as in method
     * \Swoole\Table::cmpset().
     *
     * Deleting a row with this method while traversing the table works the same way as with method
     * \Swoole\Table::del(); please check that method for details.
     *
     * @param string $key The key of the row (1 to 63 bytes).
     * @param array $expected The values the row must currently hold, keyed by column name. It must not be empty, and
     *                        each key must be the name of an existing column; otherwise a warning is triggered and
     *                        FALSE is returned.
     * @return bool TRUE if the row was deleted; FALSE if no row with the key exists, if the row doesn't hold the values
     *              expected, or on failure.
     * @see \Swoole\Table::del()
     * @see \Swoole\Table::cmpset()
     * @since 6.3.0
     */
    public function cmpdel(string $key, array $expected): bool
    {
    }

    /**
     * Check if a row exists or not in the table.
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @return bool TRUE if the row exists, FALSE otherwise.
     * @alias This method has an alias of \Swoole\Table::exist().
     * @see \Swoole\Table::exist()
     */
    public function exists(string $key): bool
    {
    }

    /**
     * Check if a row exists or not in the table.
     *
     * This method is an alias of method \Swoole\Table::exists().
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @return bool TRUE if the row exists, FALSE otherwise.
     * @alias Alias of method \Swoole\Table::exists().
     * @see \Swoole\Table::exists()
     */
    public function exist(string $key): bool
    {
    }

    /**
     * Atomically increment a row's column value.
     *
     * If the row doesn't exist yet, it is created first with all its columns initialized to 0 (or to an empty string
     * for string columns), thus the column is incremented from 0. Since Swoole 6.3.0, the column is checked before
     * the row is created, so a call that fails because of the column leaves the table untouched. Before 6.3.0, the
     * row was created first, so it stayed in the table even when the column didn't exist, with its columns holding
     * whatever its memory happened to contain.
     *
     * This method also fails with warning "unable to allocate memory" and returns FALSE when a new row has to be
     * created but the memory reserved for hash conflicts is used up (see the $conflict_proportion parameter of the
     * constructor).
     *
     * Row level locking is in effect automatically when using this method, thus there is no need to use locks here
     * manually. Same for method \Swoole\Table::decr().
     *
     * The signature of this method changed twice; neither change affects what the method accepts or returns at runtime:
     *   - before 6.3.0: public function incr(string $key, string $column, int|float $incrby = 1): int|float
     *   - 6.3.0:        public function incr(string $key, string $column, int|float $incrby = 1): int|float|false
     *   - since 6.3.1:  public function incr(string $key, string $column, mixed $incrby = 1): int|float|false
     * Swoole 6.3.0 added FALSE to the declared return type (FALSE was already returned on failure), and Swoole 6.3.1
     * declared $incrby as mixed, since the method has always converted any value passed to it (e.g., numeric string
     * "2").
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @param string $column Column name. The column must exist and must be of type Table::TYPE_INT or
     *                       Table::TYPE_FLOAT; otherwise, a warning ("column[...] does not exist" or "can't execute
     *                       'incr' on a string type column") is triggered, no column value is incremented, and FALSE
     *                       is returned.
     * @param mixed $incrby The value to increment by, normally an integer or a float. It's converted to an integer for
     *                      columns of type Table::TYPE_INT, and to a float for columns of type Table::TYPE_FLOAT, the
     *                      same way as (int) and (float) casts do; e.g., numeric string "2" is accepted as 2.
     * @return int|float|false The new value of the column, or FALSE on failure.
     * @see \Swoole\Table::decr()
     */
    public function incr(string $key, string $column, mixed $incrby = 1): int|float|false
    {
    }

    /**
     * Atomically decrement a row's column value.
     *
     * If the row doesn't exist yet, it is created first with all its columns initialized to 0 (or to an empty string
     * for string columns), thus the column is decremented from 0. Since Swoole 6.3.0, the column is checked before
     * the row is created, so a call that fails because of the column leaves the table untouched. Before 6.3.0, the
     * row was created first, so it stayed in the table even when the column didn't exist, with its columns holding
     * whatever its memory happened to contain. There is no lower bound: the new value simply goes negative when the
     * decrement is greater than the current value, for both Table::TYPE_INT and Table::TYPE_FLOAT columns.
     *
     * This method also fails with warning "unable to allocate memory" and returns FALSE when a new row has to be
     * created but the memory reserved for hash conflicts is used up (see the $conflict_proportion parameter of the
     * constructor).
     *
     * Row level locking is in effect automatically when using this method, thus there is no need to use locks here
     * manually. Same for method \Swoole\Table::incr().
     *
     * The signature of this method changed twice; neither change affects what the method accepts or returns at runtime:
     *   - before 6.3.0: public function decr(string $key, string $column, int|float $incrby = 1): int|float
     *   - 6.3.0:        public function decr(string $key, string $column, int|float $incrby = 1): int|float|false
     *   - since 6.3.1:  public function decr(string $key, string $column, mixed $incrby = 1): int|float|false
     * Swoole 6.3.0 added FALSE to the declared return type (FALSE was already returned on failure), and Swoole 6.3.1
     * declared $incrby as mixed, since the method has always converted any value passed to it (e.g., numeric string
     * "2").
     *
     * @param string $key The key of the row (1 to 63 bytes; see method \Swoole\Table::set()).
     * @param string $column Column name. The column must exist and must be of type Table::TYPE_INT or
     *                       Table::TYPE_FLOAT; otherwise, a warning ("column[...] does not exist" or "can't execute
     *                       'decr' on a string type column") is triggered, no column value is decremented, and FALSE
     *                       is returned.
     * @param mixed $incrby The value to decrement by, normally an integer or a float. It's converted to an integer for
     *                      columns of type Table::TYPE_INT, and to a float for columns of type Table::TYPE_FLOAT, the
     *                      same way as (int) and (float) casts do; e.g., numeric string "2" is accepted as 2.
     * @return int|float|false The new value of the column, or FALSE on failure.
     * @see \Swoole\Table::incr()
     */
    public function decr(string $key, string $column, mixed $incrby = 1): int|float|false
    {
    }

    /**
     * Get maximum number of rows in the table.
     *
     * This method doesn't always return the same value as property \Swoole\Table::$size. The two values are of
     * the same only after the table is created but before it's destroyed. i.e., the two values are of the same only
     * between the calls of method \Swoole\Table::create() and method \Swoole\Table::destroy().
     *
     * @return int Returns maximum number of rows in the table. If the table has been destroyed, returns 0.
     * @see \Swoole\Table::$size
     */
    public function getSize(): int
    {
    }

    /**
     * Get memory allocated (in bytes) for the table. If the table hasn't been created yet (by calling method
     * Table::create()) of if the table has been destroyed (by calling method Table::destroy()), this method
     * will return 0.
     *
     * This method doesn't always return the same value as property \Swoole\Table::$memorySize. The two values are of
     * the same only after the table is created but before it's destroyed. i.e., the two values are of the same only
     * between the calls of method \Swoole\Table::create() and method \Swoole\Table::destroy().
     *
     * Note: the value returned doesn't cover the whole memory block allocated for the table. It covers only the part
     * of the block reserved for rows in hash conflict lists, i.e., the total memory allocated minus the memory taken
     * by the main slots and by the index of the main slots.
     *
     * @return int Returns memory allocated (in bytes) for the table. If the table hasn't been created or has been destroyed, returns 0.
     * @see \Swoole\Table::$memorySize
     */
    public function getMemorySize(): int
    {
    }

    /**
     * Get statistics of the table.
     *
     * The stats array contains the following eight keys:
     *   - num: number of rows currently stored in the table (the same value as returned by method
     *     \Swoole\Table::count()).
     *   - conflict_count: number of times a new row had to be appended to a conflict list because its key was hashed
     *     to an occupied slot. Since Swoole 6.3.2, a row is counted only once it's actually appended: an attempt that
     *     fails because the memory reserved for hash conflicts is used up isn't counted, and doesn't raise
     *     conflict_max_level either. Before 6.3.2, such failed attempts made by methods \Swoole\Table::set(),
     *     \Swoole\Table::incr(), and \Swoole\Table::decr() were counted.
     *   - conflict_max_level: high water mark of the hash conflict depth, i.e., the highest number of rows ever
     *     chained after a main slot. The value is only ever raised while rows are inserted; deleting rows doesn't
     *     lower it.
     *   - insert_count: number of rows inserted since the object was constructed (rows created implicitly by methods
     *     \Swoole\Table::incr() and \Swoole\Table::decr() are included). The counter is never decremented, thus it
     *     also counts rows that have been deleted since.
     *   - update_count: number of times an existing row has been written to by methods \Swoole\Table::set(),
     *     \Swoole\Table::incr(), and \Swoole\Table::decr().
     *   - delete_count: number of rows deleted since the object was constructed.
     *   - available_slice_num: number of slices still available in the memory pool holding the rows of the conflict
     *     lists.
     *   - total_slice_num: total number of slices in the memory pool holding the rows of the conflict lists.
     *
     * Since Swoole 6.3.0, this method returns FALSE when called before the table is created. Before 6.3.0, it must not
     * be called then: it read the two slice counters from a memory pool that didn't exist yet, and crashed the process.
     *
     * @return array|false Return an array of stats information; Return FALSE if the table hasn't been created yet
     *                     (since Swoole 6.3.0) or has been destroyed (via method \Swoole\Table::destroy()).
     * @since 4.8.0
     */
    public function stats(): array|false
    {
    }

    /**
     * Rewind the table's built-in iterator back to the first row, so that a new foreach loop over the table starts
     * from the beginning.
     *
     * The row found is copied into a buffer private to the iterator (with the row's lock held while copying);
     * methods \Swoole\Table::current(), \Swoole\Table::key(), and \Swoole\Table::valid() then read from that
     * private copy.
     *
     * @see \Iterator::rewind()
     * @see https://www.php.net/manual/en/iterator.rewind.php
     * {@inheritDoc}
     */
    public function rewind(): void
    {
    }

    /**
     * Check if the table's built-in iterator currently points at a valid row, i.e., whether the traversal has more
     * rows to visit.
     *
     * @return bool TRUE if the iterator points at a valid row; FALSE once the traversal has moved past the last row.
     * @see \Iterator::valid()
     * @see https://www.php.net/manual/en/iterator.valid.php
     * {@inheritDoc}
     */
    public function valid(): bool
    {
    }

    /**
     * Advance the table's built-in iterator to the next row.
     *
     * The row found is copied into a buffer private to the iterator (with the row's lock held while copying);
     * methods \Swoole\Table::current(), \Swoole\Table::key(), and \Swoole\Table::valid() then read from that
     * private copy.
     *
     * @see \Iterator::next()
     * @see https://www.php.net/manual/en/iterator.next.php
     * {@inheritDoc}
     */
    public function next(): void
    {
    }

    /**
     * Get the row the table's built-in iterator currently points at.
     *
     * @return TRow The current row, as an associative array mapping column names to column values; NULL is returned
     *              once the traversal has moved past the last row.
     * @see \Iterator::current()
     * @see https://www.php.net/manual/en/iterator.current.php
     * {@inheritDoc}
     */
    public function current(): mixed
    {
    }

    /**
     * Get the key of the row the table's built-in iterator currently points at.
     *
     * @return string|null The key of the current row; NULL is returned once the traversal has moved past the last
     *                     row.
     * @see \Iterator::key()
     * @see https://www.php.net/manual/en/iterator.key.php
     * {@inheritDoc}
     */
    public function key(): mixed
    {
    }
}
