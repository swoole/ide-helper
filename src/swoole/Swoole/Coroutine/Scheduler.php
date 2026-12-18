<?php

declare(strict_types=1);

namespace Swoole\Coroutine;

/**
 * A scheduler for running a set of coroutines to completion.
 *
 * The scheduler collects coroutines added through methods add() and parallel(), then runs them all inside an event
 * loop when method start() is called; start() doesn't return until every coroutine (and everything they spawned)
 * has finished. It's the coroutine counterpart of starting a server: a convenient way to write standalone
 * coroutine-based scripts, e.g.,
 *
 * ```php
 * $scheduler = new Swoole\Coroutine\Scheduler();
 * $scheduler->add(function () {
 *     echo file_get_contents('https://www.example.com/'); // Non-blocking inside a coroutine (with hooks enabled).
 * });
 * $scheduler->start();
 * ```
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @alias This class has an alias of "\Co\Scheduler" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Co\Scheduler
 * @since 4.4.0
 */
final class Scheduler
{
    /**
     * Add a task (implemented in the callback).
     *
     * When the scheduler has already been started, the method emits a warning and adds nothing. Before Swoole 6.3.0,
     * it also returned FALSE in that case, although Swoole declared the return type as void; since Swoole 6.3.0, it
     * returns nothing at all, so this stub now declares the native void return type:
     *   - before: public function add(callable $func, ...$param)
     *   - now:    public function add(callable $func, ...$param): void
     *
     * Note: this stub used to name the variadic parameter $params, as "add(callable $func, ...$params)"; it is now named
     * $param, as "add(callable $func, ...$param)", matching what the Swoole extension itself declares.
     *
     * @param callable $func The callback function to run as a new coroutine once method start() is called.
     * @param mixed ...$param Arguments passed to the callback function when it starts running.
     * @see \Swoole\Coroutine\Scheduler::start()
     * @see \Swoole\Coroutine\Scheduler::parallel()
     */
    public function add(callable $func, ...$param): void
    {
    }

    /**
     * Add multiple tasks (implemented in the callback).
     *
     * Like method add(), when the scheduler has already been started, the method emits a warning and adds nothing.
     * Before Swoole 6.3.0, it also returned FALSE in that case; since Swoole 6.3.0, it returns nothing at all, so this
     * stub now declares the native void return type:
     *   - before: public function parallel(int $n, callable $func, ...$param)
     *   - now:    public function parallel(int $n, callable $func, ...$param): void
     *
     * Note: this stub used to name the variadic parameter $params, as "parallel(int $n, callable $func, ...$params)"; it
     * is now named $param, as "parallel(int $n, callable $func, ...$param)", matching what the Swoole extension itself
     * declares.
     *
     * @param int $n Number of coroutines to create, each of them running the same callback function. Since Swoole
     *               6.3.0, it must be greater than 0.
     * @param callable $func The callback function to run in each of the coroutines once method start() is called.
     * @param mixed ...$param Arguments passed to the callback function when it starts running.
     * @throws \ValueError When $n is 0 or negative (since Swoole 6.3.0).
     * @see \Swoole\Coroutine\Scheduler::start()
     * @pseudocode-included This is a built-in method in Swoole. The PHP code included inside this method is for explanation purpose only.
     */
    public function parallel(int $n, callable $func, ...$param): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->add($func, ...$param);
        }
    }

    /**
     * To set runtime configurations of coroutines.
     *
     * Since Swoole 6.3.0, an invalid option (e.g., a size string that can't be parsed, a negative HTTP/2 setting, or an
     * "exit_condition" that isn't callable) makes this method throw a \Swoole\Exception; before 6.3.0, it raised a
     * warning or a fatal error (E_ERROR) instead.
     *
     * @param array $settings An array of runtime options, e.g., "max_coroutine", "hook_flags", "socket_timeout", "enable_preemptive_scheduler", etc.
     * @throws \Swoole\Exception When an option is invalid (since Swoole 6.3.0).
     * @alias This method is an alias of method \Swoole\Coroutine::set().
     * @see \Swoole\Coroutine::set()
     */
    public function set(array $settings): void
    {
    }

    /**
     * To get runtime configurations of coroutines.
     *
     * @return array|null Returns an array of the runtime options previously set through method
     *                    \Swoole\Coroutine\Scheduler::set() (or \Swoole\Coroutine::set()), or NULL if no options
     *                    have been set yet.
     * @alias This method is an alias of method \Swoole\Coroutine::getOptions().
     * @see \Swoole\Coroutine::getOptions()
     * @since 4.6.0
     */
    public function getOptions(): ?array
    {
    }

    /**
     * Start running the list of tasks (callbacks) added through method self::add() and/or self::parallel().
     *
     * For each task, Swoole creates a new coroutine to run its callback function. The scheduler will wait for all the
     * coroutines to finish.
     *
     * @return bool Returns TRUE once the event loop has finished and all the coroutines are done. Returns FALSE if
     *              the scheduler has been started already, if the event loop fails to initialize, or if no task has
     *              been added through method add() or parallel(). Since Swoole 6.3.0, it also returns FALSE (after
     *              the event loop has finished) when a coroutine can't be created, e.g., because the "max_coroutine"
     *              limit has been reached; the tasks not started yet stay queued for a later call to this method.
     * @see \Swoole\Coroutine\Scheduler::add()
     * @see \Swoole\Coroutine\Scheduler::parallel()
     */
    public function start(): bool
    {
    }
}
