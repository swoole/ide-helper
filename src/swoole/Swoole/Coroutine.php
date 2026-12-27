<?php

declare(strict_types=1);

namespace Swoole;

use Swoole\Coroutine\Context;
use Swoole\Coroutine\Iterator;

/**
 * The core class for creating and managing coroutines.
 *
 * Coroutines are lightweight threads of execution managed by Swoole in user space: creating one is cheap, and huge
 * numbers of them can run concurrently within a single process. Whenever a coroutine performs a blocking I/O
 * operation (through Swoole's coroutine-aware APIs or hooked PHP functions), it's automatically suspended and other
 * coroutines keep running; it resumes once the I/O result is ready. This class provides static methods to create
 * coroutines (method create()), inspect and control them (e.g., methods getCid(), yield(), resume(), cancel()), and
 * configure coroutine behavior (method set()).
 *
 * Once the first coroutine has been created, a few PHP functions that can't work safely alongside coroutines are
 * disabled for the rest of the program: functions pcntl_fork(), pcntl_rfork(), pcntl_wait(), pcntl_waitpid(),
 * pcntl_sigtimedwait(), and pcntl_sigwaitinfo() (calling any of them raises an E_WARNING level error saying it has been
 * disabled for security reasons; use class \Swoole\Process to manage child processes instead, and method
 * \Swoole\Process::signal() to handle signals), plus, since Swoole 6.3.1, functions pcntl_forkx(), pcntl_waitid(),
 * pcntl_alarm(), pcntl_signal(), and pcntl_sigprocmask(), which could replace Swoole's own signal handling or timers;
 * and, since Swoole 6.2.4 on PHP 8.4 and later, function http_get_last_response_headers() (an E_WARNING level error
 * says it is not supported in Swoole coroutines; the headers it reports are shared by the whole process, so they can't
 * be told apart per coroutine).
 *
 * Since Swoole 6.3.0, each coroutine keeps its own error reporting level: calling function error_reporting() (or using
 * the @ error control operator) inside a coroutine affects that coroutine only, and a new coroutine starts with the
 * configured level (PHP configuration setting "error_reporting") instead of inheriting the current level of the code
 * that creates it. Before 6.3.0, the level was shared by all coroutines, so a change made in one coroutine (other than
 * through the @ operator) was seen by every other coroutine too.
 *
 * @alias This class has an alias of "\co" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \co
 * @see \Swoole\Runtime::enableCoroutine()
 */
class Coroutine
{
    /**
     * Create a coroutine.
     *
     * @param callable $func The function to be executed inside the new coroutine.
     * @param mixed ...$param Arguments passed to the function when the coroutine starts running.
     * @return int|false Returns the coroutine ID on success, or false on failure. Note that this method won't return
     *                   the coroutine ID back until the new coroutine yields its execution.
     * @alias This method has two alias functions: \go() and \swoole_coroutine_create().
     * @see \go()
     * @see \swoole_coroutine_create()
     */
    public static function create(callable $func, ...$param): int|false
    {
    }

    /**
     * Defers the execution of a callback function until the surrounding function of a coroutine returns. e.g.,
     * ```php
     * \Swoole\Coroutine::create(function () {  // The surrounding function of a coroutine.
     *   echo '1';
     *   \Swoole\Coroutine::defer(function () { // The callback function to be deferred.
     *     echo '3';
     *   });
     *   echo '2';
     * });
     * ```
     *
     * @param callable $callback The callback function to be executed when the surrounding function of the current coroutine returns.
     * @alias This method is an alias of function swoole_coroutine_defer().
     * @see \swoole_coroutine_defer()
     */
    public static function defer(callable $callback): void
    {
    }

    /**
     * To set runtime configurations of coroutines.
     *
     * Since Swoole 6.3.0, an invalid option (e.g., a size string that can't be parsed, a negative HTTP/2 setting, or an
     * "exit_condition" that isn't callable) makes this method throw a \Swoole\Exception; before 6.3.0, it raised a
     * warning or a fatal error (E_ERROR) instead.
     *
     * @param array $options An array of runtime options, e.g., "max_coroutine", "hook_flags", "socket_timeout", "enable_preemptive_scheduler", etc.
     * @throws \Swoole\Exception When an option is invalid (since Swoole 6.3.0).
     * @alias This method has an alias method \Swoole\Coroutine\Scheduler::set().
     * @see \Swoole\Coroutine\Scheduler::set()
     */
    public static function set(array $options): void
    {
    }

    /**
     * To get runtime configurations of coroutines.
     *
     * @return array|null Returns an array of the runtime options previously set through method \Swoole\Coroutine::set()
     *                    (or \Swoole\Coroutine\Scheduler::set()), or NULL if no options have been set yet.
     * @alias This method has an alias method \Swoole\Coroutine\Scheduler::getOptions().
     * @see \Swoole\Coroutine\Scheduler::getOptions()
     */
    public static function getOptions(): ?array
    {
    }

    /**
     * Check if a coroutine exists or not.
     *
     * @param int $cid Coroutine ID. Unlike most other methods of this class, 0 is not treated as the ID of current
     *                 coroutine here; since coroutine IDs start from 1, FALSE is always returned when 0 is given.
     * @return bool Returns true if the coroutine exists, or false if not.
     */
    public static function exists(int $cid): bool
    {
    }

    /**
     * Suspend the execution of current coroutine.
     *
     * The suspended coroutine stays inactive until it's resumed by a call to method \Swoole\Coroutine::resume() (made
     * from some other coroutine or from outside of coroutines), or until it's cancelled by a call to method
     * \Swoole\Coroutine::cancel().
     *
     * @return bool TRUE once the coroutine has been resumed; FALSE if the coroutine was cancelled while suspended, in
     *              which case function \swoole_last_error() returns error code SWOOLE_ERROR_CO_CANCELED.
     * @alias This method has an alias of \Swoole\Coroutine::suspend().
     * @see \Swoole\Coroutine::suspend()
     * @see \Swoole\Coroutine::resume()
     * @see \Swoole\Coroutine::cancel()
     */
    public static function yield(): bool
    {
    }

    /**
     * Cancel the execution of a coroutine.
     *
     * Please note that, with parameter $throw_exception left as FALSE, this method can not cancel the execution of
     * current coroutine: it fails with function \swoole_last_error() reporting SWOOLE_ERROR_CO_CANNOT_CANCEL. Since
     * Swoole 6.2.4, passing TRUE for the current coroutine is supported: the \Swoole\Coroutine\CanceledException is
     * thrown right away at the point of the call, as if by a throw statement there. Before 6.2.4, such a call
     * reported success but never actually delivered the exception.
     *
     * A coroutine that is busy with a file operation can not be cancelled; trying to force it may crash the process.
     * As an exception, since Swoole 6.2.0, when Swoole is installed with the "--enable-iouring" (or
     * "--with-liburing-dir") configuration option (so that file operations go through io_uring, a Linux facility for
     * asynchronous I/O), such operations can be cancelled like any other.
     *
     * The signature of this method changed in Swoole 6.1.0 and again in Swoole 6.3.0:
     *   - before 6.1.0: public static function cancel(int $cid): bool
     *   - 6.1.0 to 6.2: public static function cancel(int $cid, bool $throw_exception = false): bool
     *   - now:          public static function cancel(int $cid, bool $throw_exception = false, mixed $reason = null): bool
     *
     * Passing TRUE for $throw_exception lets the target coroutine clean up after itself, and (since Swoole 6.3.0) a
     * $reason passed along tells it why it was cancelled, e.g.,
     *
     * ```php
     * $cid = Swoole\Coroutine::create(function () {
     *     try {
     *         while (true) {
     *             Swoole\Coroutine::sleep(0.1);
     *         }
     *     } catch (Swoole\Coroutine\CanceledException $e) {
     *         echo "cancelled ({$e->getReason()}); releasing resources here\n";
     *     }
     * });
     * Swoole\Coroutine::sleep(0.3);
     * Swoole\Coroutine::cancel($cid, true, 'shutting down');
     * ```
     *
     * @param int $cid Coroutine ID. Unlike most other methods of this class, 0 is not treated as the ID of current
     *                 coroutine here; since coroutine IDs start from 1, FALSE is always returned when 0 is given.
     * @param bool $throw_exception When TRUE, a \Swoole\Coroutine\CanceledException is thrown inside the target
     *                              coroutine, which the coroutine can catch to clean up before it stops. The coroutine
     *                              is terminated even if it is in a state that normally can not be cancelled. When
     *                              FALSE (the default), the coroutine is simply cancelled without an exception, and
     *                              this method returns FALSE if the coroutine happens to be in a state that can not be
     *                              cancelled.
     * @param mixed $reason Why the coroutine is cancelled (since Swoole 6.3.0): any value, made available to the
     *                      target coroutine through method \Swoole\Coroutine\CanceledException::getReason(). It can
     *                      only be given together with $throw_exception set to TRUE; passing a non-NULL value while
     *                      $throw_exception is FALSE makes this method throw a \ValueError.
     * @return bool Returns true on success, or false on failure. Use function \swoole_last_error() to get the error
     *              code when failed, e.g., SWOOLE_ERROR_CO_NOT_EXISTS when the given coroutine doesn't exist,
     *              SWOOLE_ERROR_CO_CANCELED when the coroutine has already been cancelled this way (only when
     *              $throw_exception is TRUE), or SWOOLE_ERROR_CO_CANNOT_CANCEL when $throw_exception is FALSE and the
     *              coroutine is in a state that can not be cancelled.
     * @throws \ValueError When $reason is not NULL while $throw_exception is FALSE (since Swoole 6.3.0).
     * @see \Swoole\Coroutine\CanceledException
     * @see \Swoole\Coroutine\CanceledException::getReason()
     * @since 4.7.0
     */
    public static function cancel(int $cid, bool $throw_exception = false, mixed $reason = null): bool
    {
    }

    /**
     * Waits for a list of coroutines to finish.
     *
     * This method is similar to class \Swoole\Coroutine\WaitGroup and \Swoole\Coroutine\Barrier. They are different
     * implementations of the same functionality.
     *
     * @param array $cid_array An array of coroutine IDs. IDs of coroutines that don't exist any more (e.g., because the
     *                         coroutines have finished already) are skipped silently.
     * @param float $timeout The maximum time to wait for the coroutines to finish (in seconds). If specified as 0 or a
     *                       negative number (which is the default), it waits indefinitely until all the given
     *                       coroutines have finished.
     * @return bool TRUE if all the given coroutines finished in time; otherwise FALSE. Use function
     *              \swoole_last_error() to get the error code when failed. Here are the possible error codes:
     *              - SWOOLE_ERROR_INVALID_PARAMS: $cid_array is empty, or none of the given coroutines exists.
     *              - SWOOLE_ERROR_WRONG_OPERATION: $cid_array contains the ID of the calling coroutine itself, or one
     *              of the given coroutines is being waited on somewhere else already.
     *              - SWOOLE_ERROR_CO_TIMEDOUT: The given coroutines didn't all finish within the given timeout.
     *              - SWOOLE_ERROR_CO_CANCELED: The calling coroutine was cancelled while waiting.
     * @see \Swoole\Coroutine\WaitGroup
     * @see \Swoole\Coroutine\Barrier
     * @since 4.8.0
     */
    public static function join(array $cid_array, float $timeout = -1): bool
    {
    }

    /**
     * Set a limit on how long the current coroutine may keep running.
     *
     * Once the given number of seconds has passed, a \Swoole\Coroutine\TimeoutException is thrown inside the current
     * coroutine (if it is still running by then), which the coroutine can catch to clean up before it stops; if the
     * exception is not caught, the coroutine is terminated. The coroutine is terminated even if it is in a state that
     * normally can not be cancelled. E.g.,
     *
     * ```php
     * Swoole\Coroutine\run(function () {
     *     try {
     *         Swoole\Coroutine::setTimeLimit(1.0);
     *         while (true) {
     *             Swoole\Coroutine::sleep(0.1);
     *         }
     *     } catch (Swoole\Coroutine\TimeoutException $e) {
     *         echo "time limit exceeded; releasing resources here\n";
     *     }
     * });
     * ```
     *
     * This method must be called inside a coroutine, and the limit applies to the calling coroutine only. Since Swoole
     * 6.2.4, calling the method again replaces the limit set earlier (only the latest call counts), and a pending
     * limit is dropped when the coroutine finishes; before 6.2.4, every call added one more limit, and each of them
     * fired on its own.
     *
     * @param float $timeout The time limit in seconds. Fractions are honored since Swoole 6.2.4 (e.g., 0.5 means half a
     *                       second; anything below 0.001 counts as 0.001). Before 6.2.4, the fractional part was
     *                       dropped, so the limit was effectively whole seconds (1.5 behaved like 1), and a value
     *                       below 1 set no limit at all, with a warning raised. Since Swoole 6.3.0, passing 0 removes
     *                       the limit set earlier on the calling coroutine (if any) and returns TRUE; before 6.3.0, 0
     *                       left any earlier limit in place and returned FALSE. When a negative number is given, no
     *                       limit is set and FALSE is returned; before 6.2.4, a negative number raised a warning and
     *                       returned TRUE without setting a limit.
     * @return bool Returns TRUE when the time limit is set (or, since Swoole 6.3.0, removed by passing 0), or FALSE when
     *              $timeout is negative (or, before 6.3.0, 0).
     * @see \Swoole\Coroutine\TimeoutException
     * @see \Swoole\Coroutine::cancel()
     * @since 6.2.0
     */
    public static function setTimeLimit(float $timeout): bool
    {
    }

    /**
     * Check if the current coroutine has been cancelled or not.
     *
     * A coroutine can be cancelled by calling method \Swoole\Coroutine::cancel($cid) in another coroutine.
     *
     * @return bool TRUE if the current coroutine has been cancelled; otherwise FALSE.
     * @since 4.7.0
     */
    public static function isCanceled(): bool
    {
    }

    /**
     * Suspend the execution of current coroutine.
     *
     * @return bool TRUE once the coroutine has been resumed; FALSE if the coroutine was cancelled while suspended, in
     *              which case function \swoole_last_error() returns error code SWOOLE_ERROR_CO_CANCELED.
     * @alias Alias of method \Swoole\Coroutine::yield().
     * @see \Swoole\Coroutine::yield()
     */
    public static function suspend(): bool
    {
    }

    /**
     * Resume the execution of given coroutine.
     *
     * Only coroutines suspended by method \Swoole\Coroutine::yield() (or its alias suspend()) can be resumed by this
     * method; coroutines that are waiting for I/O operations to finish can not.
     *
     * @param int $cid Coroutine ID.
     * @return bool Returns true if successfully resumed, or false on failure (e.g., when the given coroutine doesn't
     *              exist, or when it's waiting for an I/O operation to finish instead of being suspended by method
     *              \Swoole\Coroutine::yield()).
     * @see \Swoole\Coroutine::yield()
     */
    public static function resume(int $cid): bool
    {
    }

    /**
     * Get statistics of coroutines and related resources within the process.
     *
     * @return array Returns an array with the following fields in it:
     *               - event_num: Number of events being watched by the event loop.
     *               - signal_listener_num: Number of signal listeners. Not present in native Windows builds of Swoole,
     *               which Swoole supports since 6.3.0.
     *               - aio_task_num: Number of pending tasks in the thread pool that handles file I/O and blocking operations.
     *               - aio_worker_num: Number of worker threads in that thread pool.
     *               - aio_idle_worker_num: Since Swoole 6.3.0, number of worker threads in that thread pool that are
     *               idle, waiting for a task.
     *               - aio_pending_release_worker_num: Since Swoole 6.3.0, number of worker threads (0 or 1) currently
     *               being shut down because they stayed idle for too long.
     *               - aio_peak_worker_num: Since Swoole 6.3.0, the highest number of worker threads the thread pool
     *               has had at the same time.
     *               - aio_created_worker_num: Since Swoole 6.3.0, total number of worker threads created so far.
     *               - aio_released_worker_num: Since Swoole 6.3.0, total number of worker threads shut down so far
     *               because they stayed idle for too long.
     *               - aio_scale_up_count: Since Swoole 6.3.0, number of times the thread pool added worker threads
     *               because tasks were piling up in the queue.
     *               - aio_scale_down_count: Since Swoole 6.3.0, number of times the thread pool shut down an idle
     *               worker thread.
     *               - aio_queue_size: Size of the task queue of that thread pool.
     *               - c_stack_size: Size of the C stack allocated for each coroutine (in bytes).
     *               - coroutine_num: Number of active coroutines.
     *               - coroutine_peak_num: Peak number of active coroutines.
     *               - coroutine_last_cid: ID of the most recently created coroutine.
     *               - iouring_task_num: Since Swoole 6.2.0, number of in-flight io_uring tasks on the current thread.
     *               Present only when Swoole is installed with the "--enable-iouring" (or "--with-liburing-dir")
     *               configuration option and an io_uring instance has been created on the current thread.
     *               - iouring_sq_usage_percent: Since Swoole 6.2.0, how full the io_uring submission queue is, as a
     *               whole-number percentage from 0 to 100. Same availability as iouring_task_num.
     *               - iouring_waiting_task_num: Since Swoole 6.2.0, number of tasks waiting for room in the io_uring
     *               submission queue because it's currently full. Same availability as iouring_task_num.
     *               - iocp_task_num: Since Swoole 6.3.0, number of in-flight tasks of the Windows I/O completion port
     *               on the current thread. Present only in native Windows builds of Swoole.
     *               - iocp_blocking_task_num: Since Swoole 6.3.0, number of those tasks that keep the event loop from
     *               exiting until they finish.
     *               Present only in native Windows builds of Swoole.
     */
    public static function stats(): array
    {
    }

    /**
     * Get the ID of current coroutine. A coroutine ID is a unique positive integer within the same process.
     *
     * @return int Returns the ID of current coroutine, or -1 when called from a non-coroutine context.
     * @alias This method has an alias of \Swoole\Coroutine::getuid().
     * @see \Swoole\Coroutine::getuid()
     */
    public static function getCid(): int
    {
    }

    /**
     * Get the ID of current coroutine. A coroutine ID is a unique positive integer within the same process.
     *
     * @return int Returns the ID of current coroutine, or -1 when called from a non-coroutine context.
     * @alias Alias of method \Swoole\Coroutine::getCid().
     * @see \Swoole\Coroutine::getCid()
     */
    public static function getuid(): int
    {
    }

    /**
     * Get ID of the parent coroutine.
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @return int|false There are three possible return values:
     *                   - >= 1: ID of the "parent" coroutine from which the specified coroutine was created.
     *                   - -1: If the specified coroutine is created from a non-coroutine context.
     *                   - FALSE: If the specified coroutine doesn't exist, which includes the case where the method is
     *                   called with no argument (or with 0) from a non-coroutine context.
     */
    public static function getPcid(int $cid = 0): int|false
    {
    }

    /**
     * Return the Context object of the specified coroutine.
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @return Context|null Return the Context object of the specified coroutine. If the specified coroutine does not
     *                      exist or the Context object of the coroutine has been destroyed, NULL will be returned.
     */
    public static function getContext(int $cid = 0): ?Context
    {
    }

    /**
     * Generate a backtrace of the specified coroutine.
     *
     * This method is similar to built-in function \debug_backtrace().
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @param int $options A bitmask for the following options: DEBUG_BACKTRACE_PROVIDE_OBJECT, DEBUG_BACKTRACE_IGNORE_ARGS.
     * @param int $limit To limit the number of stack frames returned. By default (limit=0) it returns all stack frames.
     * @return array|false Returns an array of associative arrays, or FALSE if the specified coroutine does not exist.
     * @see \debug_backtrace()
     */
    public static function getBackTrace(int $cid = 0, int $options = DEBUG_BACKTRACE_PROVIDE_OBJECT, int $limit = 0): array|false
    {
    }

    /**
     * Print a PHP backtrace of the specified coroutine.
     *
     * This method is similar to built-in function \debug_print_backtrace().
     *
     * If the specified coroutine doesn't exist, nothing is printed, and function \swoole_last_error() returns error
     * code SWOOLE_ERROR_CO_NOT_EXISTS.
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @param int $options A bitmask for the following option(s): DEBUG_BACKTRACE_IGNORE_ARGS.
     * @param int $limit To limit the number of stack frames printed. By default (limit=0) it prints all stack frames.
     * @see \debug_print_backtrace()
     */
    public static function printBackTrace(int $cid = 0, int $options = 0, int $limit = 0): void
    {
    }

    /**
     * Get how long the specified coroutine has been running.
     *
     * The returned value is the wall-clock time elapsed since the coroutine was created, in milliseconds.
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @return int Returns the time elapsed since the specified coroutine was created (in milliseconds), or -1 if the
     *             specified coroutine doesn't exist (including when the method is called with no argument, or with 0,
     *             from a non-coroutine context).
     * @since 4.5.0
     */
    public static function getElapsed(int $cid = 0): int
    {
    }

    /**
     * Get how much memory the PHP call stack of a coroutine is using.
     *
     * @param int $cid Coroutine ID. If not specified or specified as 0, ID of current coroutine will be used.
     * @return int|false Memory used by the PHP call stack of the coroutine, in bytes; FALSE if the specified coroutine
     *                   doesn't exist, in which case function \swoole_last_error() returns error code
     *                   SWOOLE_ERROR_CO_NOT_EXISTS.
     * @since 4.8.0
     */
    public static function getStackUsage(int $cid = 0): int|false
    {
    }

    /**
     * Get a list of all running coroutines within the process. e.g.,
     * ```php
     * foreach (\Swoole\Coroutine::list() as $cid) {
     *   var_dump(\Swoole\Coroutine::getBackTrace($cid));
     * };
     * ```
     *
     * @return Iterator An iterator over the IDs of all running coroutines within the process.
     * @alias This method has an alias of \Swoole\Coroutine::listCoroutines().
     * @see \Swoole\Coroutine::listCoroutines()
     * @since 4.4.0
     */
    public static function list(): Iterator
    {
    }

    /**
     * Get a list of all running coroutines within the process. e.g.,
     * ```php
     * foreach (\Swoole\Coroutine::listCoroutines() as $cid) {
     *   var_dump(\Swoole\Coroutine::getBackTrace($cid));
     * };
     * ```
     *
     * @return Iterator An iterator over the IDs of all running coroutines within the process.
     * @alias Alias of method \Swoole\Coroutine::list().
     * @see \Swoole\Coroutine::list()
     * @since 4.4.0
     */
    public static function listCoroutines(): Iterator
    {
    }

    /**
     * Allow the preemptive scheduler to interrupt the current coroutine.
     *
     * The preemptive scheduler forces a coroutine to yield once it has occupied the CPU for more than 10 milliseconds
     * without doing any I/O, so that a CPU-intensive coroutine can not block all the other coroutines running in the
     * same process. Every newly created coroutine allows preemption by default; this method only makes sense after
     * method \Swoole\Coroutine::disableScheduler() has been called in the same coroutine.
     *
     * The preemptive scheduler itself has to be turned on globally first, either through ini directive
     * "swoole.enable_preemptive_scheduler", or through runtime option "enable_preemptive_scheduler" (see method
     * \Swoole\Coroutine::set()). Otherwise, no coroutine gets preempted no matter what this method returns.
     *
     * Since Swoole 6.3.3, a coroutine is never preempted while a class is being autoloaded; before, other coroutines
     * could fail with a "Class not found" error in that case.
     *
     * To understand how it works, please check examples under section "CPU-intensive job scheduling" of repository [deminy/swoole-by-examples](https://github.com/deminy/swoole-by-examples).
     *
     * @return bool TRUE if preemption was disabled for the current coroutine and is now enabled; FALSE if it is enabled
     *              already, or if the method is called from a non-coroutine context.
     * @see \Swoole\Coroutine::disableScheduler()
     * @see \Swoole\Coroutine::set() Runtime option "enable_preemptive_scheduler" turns on the preemptive scheduler.
     * @see https://github.com/deminy/swoole-by-examples/blob/master/examples/csp/scheduling/toggle-preemptive-scheduler.php
     * @since 4.4.0
     */
    public static function enableScheduler(): bool
    {
    }

    /**
     * Stop the preemptive scheduler from interrupting the current coroutine.
     *
     * Once called, the current coroutine is never forced to yield by the preemptive scheduler; it keeps the CPU until
     * it finishes, does I/O, or yields explicitly. This affects the calling coroutine only, and can be reverted by
     * method \Swoole\Coroutine::enableScheduler().
     *
     * To understand how it works, please check examples under section "CPU-intensive job scheduling" of repository [deminy/swoole-by-examples](https://github.com/deminy/swoole-by-examples).
     *
     * @return bool TRUE if preemption was enabled for the current coroutine and is now disabled; FALSE if it is
     *              disabled already, or if the method is called from a non-coroutine context.
     * @see \Swoole\Coroutine::enableScheduler()
     * @see \Swoole\Coroutine::set() Runtime option "enable_preemptive_scheduler" turns on the preemptive scheduler.
     * @see https://github.com/deminy/swoole-by-examples/blob/master/examples/csp/scheduling/toggle-preemptive-scheduler.php
     * @since 4.4.0
     */
    public static function disableScheduler(): bool
    {
    }

    /**
     * Get execution time of current coroutine.
     *
     * The execution time of a coroutine is the time from the moment when the coroutine is created to the moment when
     * this method is called, minus the time spent in the I/O wait state, e.g.,
     * ```php
     * \Swoole\Coroutine::create(function () { // Create a new coroutine.
     *     // Here is some mathematical calculation that takes 3 seconds to finish.
     *
     *     \Swoole\Coroutine::sleep(5); // A sleep function call to sleep for 5 seconds.
     *
     *     // Next call returns an integer that is close to 3_000_000 (microseconds) but not 8_000_000 (microseconds).
     *     \Swoole\Coroutine::getExecuteTime();
     * });
     * ```
     *
     * This method is available only when Swoole is installed with option "--enable-swoole-coro-time" included.
     *
     * The official Docker images of Swoole (phpswoole/swoole) doesn't have option "--enable-swoole-coro-time" included
     * when installing Swoole. Thus, this method can not be used directly in the official Docker images of Swoole.
     *
     * @return int Return the execution time of current coroutine in microseconds, or -1 if not executed within a coroutine.
     * @since 5.0.0
     */
    public static function getExecuteTime(): int
    {
    }

    /**
     * Get the IPv4/IPv6 address corresponding to a given Internet host name.
     *
     * @param string $domain_name The host name.
     * @param int $type The type of address to resolve. Should be either AF_INET or AF_INET6. By default, it resolves to
     *                  an IPv4 address.
     * @param float $timeout The timeout for domain resolving (in seconds).
     *                       - > 0.001: The timeout value in seconds.
     *                       - <= 0: No timeout.
     *                       - Otherwise: 0.001 second. This is the minimum number of seconds that can be used for
     *                       time-related operations in Swoole, as denoted by constant SWOOLE_TIMER_MIN_SEC.
     * @return string|false Return the IPv4/IPv6 address on success, or FALSE on failure.
     *                      When the DNS query returns multiple IPv4/IPv6 addresses and Swoole is installed with the
     *                      "--enable-cares" configuration option (so that library c-ares is used), runtime option
     *                      \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM determines which address to return:
     *                      - If TRUE (enabled), a random address is returned.
     *                      - If FALSE (disabled, the default), the first address is returned.
     *                      Without c-ares, the first address reported by the operating system is always returned.
     *                      The result is cached in memory for 60 seconds by default. The expiration time can be
     *                      configured through runtime option \Swoole\Constant::OPTION_DNS_CACHE_EXPIRE.
     *
     * @see \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM Runtime option to enable random DNS lookup (disabled by default).
     * @see \Swoole\Constant::OPTION_DNS_CACHE_EXPIRE Runtime option to set expiration time of DNS cache (in seconds).
     * @see https://www.php.net/gethostbyname The built-in PHP function \gethostbyname()
     *      There are a few differences between this method and the built-in PHP function \gethostbyname():
     *      - PHP function \gethostbyname() only works for IPv4 addresses. This method works for both IPv4 and IPv6 addresses.
     *      - PHP function \gethostbyname() works in blocking mode. This method works in non-blocking mode when invoked in a
     *        coroutine.
     *      - PHP function \gethostbyname() doesn't cache the result. This method caches the result of DNS query in memory.
     *        The result is cached for 60 seconds by default. The expiration time can be configured through runtime option
     *        \Swoole\Constant::OPTION_DNS_CACHE_EXPIRE.
     *      - PHP function \gethostbyname() uses the C function gethostbyname() to resolve the host name. This method uses
     *        C library c-ares if available.
     *
     * @see \Swoole\Coroutine::dnsLookup() This method is very similar to method \Swoole\Coroutine::dnsLookup(), with a
     *      few differences.
     *      - When multiple IPv4/IPv6 addresses are returned during DNS query, both methods rely on runtime option
     *        \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM to determine which address to return (for this method, only
     *        when c-ares is used). By default, the first address is returned.
     *      - When library c-ares is available, both methods use c-ares to resolve the host name and return the same result.
     *      - When library c-ares is not available, method dnsLookup() makes a DNS query through UDP socket, while method
     *        gethostbyname() relies on the C function gethostbyname() to resolve the host name.
     *      - They use different runtime options to configure the behavior of caching DNS query result.
     *      - Parameter $timeout doesn't always have the same meaning in both methods, although most times they are the same.
     * @see \Swoole\Coroutine::getaddrinfo()
     * @see \Swoole\Coroutine\System::gethostbyname()
     * @alias This method has an alias method \Swoole\Coroutine\System::gethostbyname().
     */
    public static function gethostbyname(string $domain_name, int $type = AF_INET, float $timeout = -1): string|false
    {
    }

    /**
     * Lookup the IPv4/IPv6 address corresponding to a given Internet host name.
     *
     * @param string $domain_name The domain name to be resolved. Since Swoole 6.3.2, a name ending with a single dot
     *                            (a fully qualified name such as "example.com.") is resolved the same as the name
     *                            without the dot when Swoole is built without c-ares (in Swoole 6.3.0 and 6.3.1, such
     *                            a name failed as an invalid domain name in that case).
     * @param float $timeout The timeout for domain resolving (in seconds). No timeout if $timeout is no greater than 0.0.
     *                       When omitted, the value of runtime option "socket_dns_timeout" (60 seconds by default) is
     *                       used.
     * @param int $type The type of address to resolve. Should be either AF_INET or AF_INET6. Before Swoole 4.7.0, only AF_INET is supported.
     * @return string|false returns the resolved IP address on success, or false on failure.
     *                      Runtime option \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM determines which address to return
     *                      when multiple IPv4/IPv6 addresses are returned during DNS query.
     *                      - If TRUE (enabled), a random address is returned.
     *                      - If FALSE (disabled, the default), the first address is returned.
     *                      The result is cached in memory for 60 seconds by default. The expiration time can be
     *                      configured through runtime option \Swoole\Constant::OPTION_DNS_CACHE_REFRESH_TIME. Since
     *                      Swoole 6.3.0, AF_INET and AF_INET6 lookups of the same domain name are cached separately.
     *                      Before 6.3.0, the cache was keyed by the domain name only, so an address cached by an
     *                      AF_INET lookup was also returned for an AF_INET6 lookup of the same domain name (and vice
     *                      versa) until it expired.
     *                      When the lookup fails, function swoole_last_error() returns
     *                      SWOOLE_ERROR_DNSLOOKUP_RESOLVE_FAILED, whatever the cause (including when the domain name
     *                      can't be resolved within the given timeout). An empty domain name makes the method raise a
     *                      warning and return FALSE without a lookup.
     * @see \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM Runtime option to enable random DNS lookup (disabled by default).
     * @see \Swoole\Constant::OPTION_DNS_CACHE_REFRESH_TIME Runtime option to set refresh time for DNS cache (in seconds).
     * @see \Swoole\Coroutine::gethostbyname() This method is very similar to method \Swoole\Coroutine::gethostbyname(),
     *      with a few differences.
     *      - When multiple IPv4/IPv6 addresses are returned during DNS query, both methods rely on runtime option
     *        \Swoole\Constant::OPTION_DNS_LOOKUP_RANDOM to determine which address to return (method gethostbyname()
     *        only when c-ares is used). By default, the first address is returned.
     *      - When library c-ares is available, both methods use c-ares to resolve the host name and return the same result.
     *      - When library c-ares is not available, method dnsLookup() makes a DNS query through UDP socket, while method
     *        gethostbyname() relies on the C function gethostbyname() to resolve the host name.
     *      - They use different runtime options to configure the behavior of caching DNS query result.
     *      - Parameter $timeout doesn't always have the same meaning in both methods, although most times they are the same.
     * @see \swoole_async_dns_lookup_coro()
     * @alias This method is an alias of function \swoole_async_dns_lookup_coro().
     */
    public static function dnsLookup(string $domain_name, float $timeout = 60, int $type = AF_INET): string|false
    {
    }

    /**
     * Execute a shell command, in a coroutine-friendly way.
     *
     * Please check documentation of method \Swoole\Coroutine\System::exec() for more details.
     *
     * @param string $command The command to be executed.
     * @param bool $get_error_stream If TRUE, the error output of the command (its standard error) is captured as part
     *                               of field "output" of the return value as well.
     * @return array|false Returns FALSE if the command fails to run; otherwise, returns an array with fields "output",
     *                     "code", and "signal" in it.
     * @alias Alias of method \Swoole\Coroutine\System::exec().
     * @see \Swoole\Coroutine\System::exec()
     */
    public static function exec(string $command, bool $get_error_stream = false): array|false
    {
    }

    /**
     * Pause the current coroutine for the given number of seconds.
     *
     * Please check documentation of method \Swoole\Coroutine\System::sleep() for more details.
     *
     * @param float $seconds Number of seconds to sleep. It must be no less than 0.001 (one millisecond).
     * @return bool TRUE once the time is up; FALSE if $seconds is less than 0.001, or if the coroutine is cancelled
     *              while sleeping.
     * @alias Alias of method \Swoole\Coroutine\System::sleep().
     * @see \Swoole\Coroutine\System::sleep()
     */
    public static function sleep(float $seconds): bool
    {
    }

    /**
     * Resolve a host name into a list of IPv4/IPv6 addresses.
     *
     * This method is a coroutine-friendly wrapper of the C function getaddrinfo(3): the actual lookup is executed in a
     * thread pool so that the calling coroutine doesn't block the process. Unlike method
     * \Swoole\Coroutine::gethostbyname(), it returns all the resolved addresses instead of a single one, and it doesn't
     * cache the result.
     *
     * @param string $domain The host name to be resolved. It can't be an empty string.
     * @param int $family The type of address to resolve. Should be either AF_INET or AF_INET6.
     * @param int $socktype The socket type to resolve for, e.g., SOCK_STREAM or SOCK_DGRAM.
     * @param int $protocol The protocol to resolve for, e.g., STREAM_IPPROTO_TCP or STREAM_IPPROTO_UDP.
     * @param string|null $service The service name or port number to resolve, as accepted by getaddrinfo(3).
     * @param float $timeout The timeout for domain resolving (in seconds). No timeout if it's not greater than 0.
     * @return array|false Returns a list of resolved IP addresses (at most 16 of them) on success, or FALSE on failure.
     *                     Use function \swoole_last_error() to get the error code when failed.
     *
     * @see \Swoole\Coroutine::gethostbyname()
     * @see https://man7.org/linux/man-pages/man3/getaddrinfo.3.html The C function getaddrinfo(3) wrapped by this method.
     * @see \Swoole\Coroutine\System::getaddrinfo()
     * @alias Alias of method \Swoole\Coroutine\System::getaddrinfo().
     */
    public static function getaddrinfo(string $domain, int $family = AF_INET, int $socktype = SOCK_STREAM, int $protocol = STREAM_IPPROTO_TCP, ?string $service = null, float $timeout = -1): array|false
    {
    }

    /**
     * Get information about the filesystem that the given path belongs to (e.g., total and free disk space).
     *
     * Please check documentation of method \Swoole\Coroutine\System::statvfs() for more details.
     *
     * @param string $path Path of any file or directory on the filesystem.
     * @return array|false Returns an array of filesystem statistics, with fields like "bsize", "blocks", "bfree", and
     *                     "bavail" in it; since Swoole 6.3.0, FALSE when the information can't be retrieved (before
     *                     6.3.0, the return type was declared as array).
     * @alias Alias of method \Swoole\Coroutine\System::statvfs().
     * @see \Swoole\Coroutine\System::statvfs()
     */
    public static function statvfs(string $path): array|false
    {
    }

    /**
     * Read a whole file into a string, in a coroutine-friendly way.
     *
     * Please check documentation of method \Swoole\Coroutine\System::readFile() for more details.
     *
     * @param string $filename Path of the file to read.
     * @param int $flag Either 0 (the default) or constant LOCK_EX (to acquire an exclusive lock on the file while
     *                  reading it). Since Swoole 6.1.2, constant FILE_LOCK can be used in place of LOCK_EX.
     * @return string|false Returns the content of the file on success, or FALSE on failure.
     * @alias Alias of method \Swoole\Coroutine\System::readFile().
     * @see \Swoole\Coroutine\System::readFile()
     */
    public static function readFile(string $filename, int $flag = 0): string|false
    {
    }

    /**
     * Write a string to a file, in a coroutine-friendly way.
     *
     * Please check documentation of method \Swoole\Coroutine\System::writeFile() for more details.
     *
     * @param string $filename Path of the file to write to.
     * @param string $fileContent The content to write to the file.
     * @param int $flags A bitmask made of constants FILE_APPEND and LOCK_EX, same as in the built-in PHP function
     *                   \file_put_contents(). Since Swoole 6.1.2, constant FILE_LOCK can be used in place of LOCK_EX.
     * @return int|false Returns the number of bytes written on success, or FALSE on failure.
     * @alias Alias of method \Swoole\Coroutine\System::writeFile().
     * @see \Swoole\Coroutine\System::writeFile()
     */
    public static function writeFile(string $filename, string $fileContent, int $flags = 0): int|false
    {
    }

    /**
     * Wait for any child process of the current process to exit, in a coroutine-friendly way.
     *
     * Please check documentation of method \Swoole\Coroutine\System::wait() for more details.
     *
     * This method is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @param float $timeout The maximum time to wait (in seconds). If specified as a negative number (which is the
     *                       default), it waits indefinitely until a child process exits.
     * @return array|false Returns FALSE on failure; otherwise, returns an array with fields "pid", "code", and "signal" in it.
     * @alias Alias of method \Swoole\Coroutine\System::wait().
     * @see \Swoole\Coroutine\System::wait()
     * @since 4.5.0
     */
    public static function wait(float $timeout = -1): array|false
    {
    }

    /**
     * Wait for a specific child process of the current process to exit, in a coroutine-friendly way.
     *
     * Please check documentation of method \Swoole\Coroutine\System::waitPid() for more details.
     *
     * This method is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @param int $pid Process ID of the child process to wait for.
     * @param float $timeout The maximum time to wait (in seconds). If specified as a negative number (which is the
     *                       default), it waits indefinitely until the child process exits.
     * @return array|false Returns FALSE on failure; otherwise, returns an array with fields "pid", "code", and "signal" in it.
     * @alias Alias of method \Swoole\Coroutine\System::waitPid().
     * @see \Swoole\Coroutine\System::waitPid()
     * @since 4.5.0
     */
    public static function waitPid(int $pid, float $timeout = -1): array|false
    {
    }

    /**
     * Wait for given signal(s) with a timeout.
     *
     * Please check documentation of method \Swoole\Coroutine\System::waitSignal() for more details.
     *
     * This method is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @param int|array<int> $signals An integer or an array of integers representing the signal number(s).
     *                                Before Swoole 6.0.0, only integer is supported.
     * @param float $timeout The timeout value in seconds. Minimum value is 0.001. -1 means no timeout.
     * @return int|false Returns the signal number received on success, or false on failure.
     * @alias Alias of method \Swoole\Coroutine\System::waitSignal().
     * @see \Swoole\Coroutine\System::waitSignal()
     * @since 4.5.0
     */
    public static function waitSignal(int|array $signals, float $timeout = -1): int|false
    {
    }

    /**
     * Wait until a socket becomes readable and/or writable.
     *
     * Please check documentation of method \Swoole\Coroutine\System::waitEvent() for more details.
     *
     * @param mixed $socket The socket to watch. It can be a stream resource, a \Socket object of the PHP sockets
     *                      extension, or a Swoole object representing a socket connection.
     * @param int $events a SWOOLE_EVENT_READ or SWOOLE_EVENT_WRITE event, or both (SWOOLE_EVENT_READ | SWOOLE_EVENT_WRITE).
     * @param float $timeout The maximum time to wait (in seconds). If specified as a negative number (which is the
     *                       default), it waits indefinitely until one of the given events happens.
     * @return int|false Returns the event(s) that happened on the socket (a bitmask of SWOOLE_EVENT_READ and
     *                   SWOOLE_EVENT_WRITE) on success, or FALSE on failure.
     * @alias Alias of method \Swoole\Coroutine\System::waitEvent().
     * @see \Swoole\Coroutine\System::waitEvent()
     * @since 4.5.0
     */
    public static function waitEvent(mixed $socket, int $events = SWOOLE_EVENT_READ, float $timeout = -1): int|false
    {
    }
}
