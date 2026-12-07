<?php

declare(strict_types=1);

namespace Swoole;

/**
 * A native operating-system thread running PHP code.
 *
 * Creating an object of this class starts a new thread that runs a given PHP script file in a fresh, isolated PHP
 * environment: the new thread doesn't share any global variables, classes, or functions with its creator. Data can be
 * passed to the thread as constructor arguments (read back in the thread through method Thread::getArguments()), and
 * shared between threads through the thread-safe containers \Swoole\Thread\Map, \Swoole\Thread\ArrayList, and
 * \Swoole\Thread\Queue. Use method join() to wait for a thread to finish.
 *
 * The main thread must not finish while other threads are still running: when its PHP script ends with threads still
 * active, Swoole prints a warning ("... active threads are running, cannot exit safely.") and terminates the whole
 * process with exit status 200. Join every thread (or make sure they have all finished) before the script ends.
 *
 * This class is available only when PHP is compiled with Zend Thread Safety (ZTS) enabled and Swoole is installed with
 * the "--enable-swoole-thread" configuration option.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @since 6.0.0
 */
final class Thread
{
    /**
     * The number of concurrent threads supported by the hardware.
     *
     * Note that value of this constant is system- and implementation- specific, and may not be exact, but just an
     * approximation. The actual value on your machine could be smaller or (much) larger than the number hardcoded here.
     */
    public const HARDWARE_CONCURRENCY = 12;

    /**
     * Name of the thread API PHP was built with, as reported by PHP's thread-safety layer (TSRM).
     *
     * The value is platform-dependent: it's "POSIX Threads" on Linux and macOS (the value shown in this stub), or
     * "Windows Threads" on Windows.
     */
    public const API_NAME = 'POSIX Threads';

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): the operating
     * system's standard time-sharing policy, which is the default for regular threads.
     *
     * This constant isn't defined in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @see \Swoole\Thread::setPriority()
     * @see \Swoole\Thread::getPriority()
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_OTHER = 0;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): the
     * first-in-first-out real-time policy, under which a thread keeps running until it blocks or a higher-priority
     * thread becomes runnable. Using it usually requires elevated (root) privileges.
     *
     * This constant isn't defined in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @see \Swoole\Thread::setPriority()
     * @see \Swoole\Thread::getPriority()
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_FIFO = 1;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): the round-robin
     * real-time policy, which behaves like Thread::SCHED_FIFO except that each thread is only allowed to run for a
     * limited time slice before the next thread of the same priority gets a turn. Using it usually requires elevated
     * (root) privileges.
     *
     * This constant isn't defined in native Windows builds of Swoole, which Swoole supports since 6.3.0.
     *
     * @see \Swoole\Thread::setPriority()
     * @see \Swoole\Thread::getPriority()
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_RR = 2;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): like
     * Thread::SCHED_OTHER, but tuned for non-interactive, CPU-intensive batch work, which the scheduler treats as
     * slightly less urgent.
     *
     * This constant is defined only on systems whose scheduler provides the SCHED_BATCH policy (Linux).
     *
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_BATCH = 3;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): an
     * "isochronous" policy meant for soft real-time work without needing root privileges. Linux reserves the name but
     * doesn't implement it, so the constant usually doesn't exist.
     *
     * This constant is defined only on systems whose scheduler provides the SCHED_ISO policy.
     */
    public const SCHED_ISO = 4;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): for very
     * low-priority background work, which only gets to run when nothing else wants the CPU.
     *
     * This constant is defined only on systems whose scheduler provides the SCHED_IDLE policy (Linux).
     *
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_IDLE = 5;

    /**
     * Scheduling policy for methods \Swoole\Thread::setPriority() and \Swoole\Thread::getPriority(): a real-time
     * policy that schedules work by deadline rather than by priority. Using it requires elevated (root) privileges.
     *
     * This constant is defined only on systems whose scheduler provides the SCHED_DEADLINE policy (Linux).
     *
     * @see https://man7.org/linux/man-pages/man7/sched.7.html
     */
    public const SCHED_DEADLINE = 6;

    /**
     * Thread ID. Default is 0.
     *
     * @readonly
     */
    public int $id = 0;

    /**
     * The constructor.
     *
     * Since Swoole 6.2.4, calling the constructor a second time on the same object throws an \Error, since that would
     * replace the thread the object already manages.
     *
     * Since Swoole 6.3.0, the thread can run a built-in PHP function instead of a PHP script file: when $entry is the
     * name of a function provided by PHP or by an extension (e.g., "sleep"), or of a public static method of a built-in
     * class (written as "ClassName::methodName"), the thread calls it with $args as its arguments, e.g.,
     * ```php
     * $thread = new Swoole\Thread('usleep', 100000);
     * ```
     * Functions and classes defined in PHP code can't be used this way, since a new thread starts with none of them
     * loaded. Arrays passed to such a function arrive as plain PHP arrays.
     *
     * The signature of this method changed in Swoole 6.3.0 (only the name of the first parameter changed):
     *   - before: public function __construct(string $script_file, mixed ...$args)
     *   - now:    public function __construct(string $entry, mixed ...$args)
     *
     * @param string $entry Path to the PHP script file that will be executed in the thread, or (since Swoole 6.3.0) the
     *                      name of a built-in function or public static method to call in it, as described above.
     * @param mixed ...$args List of arguments to pass to the PHP script file (or to the built-in function).
     *                       Inside a thread running a script, these arguments can be accessed via method
     *                       Thread::getArguments().
     * @throws Exception When $entry is an empty string, or when the operating system fails to create the new thread.
     * @throws \Error When the constructor is called more than once on the same object (since Swoole 6.2.4).
     * @throws \ValueError When the thread runs a PHP script file and one of the arguments is an array that contains
     *                     itself through a reference (since Swoole 6.3.1).
     * @see Thread::getArguments()
     * @see Thread::getResult()
     */
    public function __construct(string $entry, mixed ...$args)
    {
    }

    /**
     * Check if this thread is still running or not.
     *
     * @return bool TRUE if the thread is still running, or FALSE if it has finished its execution.
     * @since 6.0.2
     */
    public function isAlive(): bool
    {
    }

    /**
     * Blocks the main thread (the calling thread) until this thread finishes its execution.
     *
     * @return bool TRUE once the thread has finished, or FALSE right away when the thread isn't joinable, i.e., when
     *              it has already been joined or detached.
     * @see \Swoole\Thread::joinable()
     * @see https://en.cppreference.com/w/cpp/thread/thread/join
     */
    public function join(): bool
    {
    }

    /**
     * Checks if this thread is joinable or not.
     *
     * A thread is joinable if it hasn't been joined nor detached. A thread that has finished executing code, but has
     * not yet been joined is still considered an active thread of execution and is therefore joinable.
     *
     * @return bool TRUE if the thread is joinable, FALSE otherwise.
     * @see https://en.cppreference.com/w/cpp/thread/thread/joinable
     */
    public function joinable(): bool
    {
    }

    /**
     * Get the exit status of this thread.
     *
     * @return int Exit status of the thread. It stays 0 while the thread is still running, and holds the exit status
     *             of the thread's PHP script once the thread has finished.
     */
    public function getExitStatus(): int
    {
    }

    /**
     * Get the value returned by the thread once it has finished.
     *
     * That's the value the thread's PHP script returned with a top-level return statement, or the return value of the
     * built-in function the thread ran (see the constructor). The value is serialized when the thread finishes and
     * unserialized here, so it can be of any serializable type.
     *
     * This feature requires PHP 8.4 or later; on older PHP versions, this method always returns NULL.
     *
     * @return mixed The value returned by the thread, or NULL when it returned nothing (or when the thread ended with
     *               an uncaught exception or a fatal error).
     * @throws \Error When the thread hasn't finished yet (or has never been started).
     * @see Thread::getExitStatus()
     * @since 6.3.0
     */
    public function getResult(): mixed
    {
    }

    /**
     * Separate this thread from the main thread (the calling thread), allowing its execution to continue independently.
     * This thread will run in the background, and the main thread (the calling thread) will not wait for it to finish.
     *
     * @return bool TRUE if detached successfully, FALSE otherwise.
     * @see https://en.cppreference.com/w/cpp/thread/thread/detach
     */
    public function detach(): bool
    {
    }

    /**
     * Get the list of arguments passed to the thread.
     *
     * The arguments are the same as the ones passed to the constructor of the thread, excluding the script file.
     *
     * @return array|null List of arguments passed to the constructor of the thread, or NULL when the current thread
     *                    wasn't created with extra arguments (e.g., when the call is made from the main thread).
     * @see Thread::__construct()
     */
    public static function getArguments(): ?array
    {
    }

    /**
     * Get the ID of the current thread (the thread the call is made from).
     *
     * The ID is the one assigned by the threading library (pthreads); it's unique among running threads of the
     * process, but may be reused after a thread finishes. To get the thread ID assigned by the operating system,
     * use method getNativeId() instead. On Windows, this method returns the operating system's own thread ID, the
     * same value method getNativeId() returns.
     *
     * @return int ID of the current thread.
     * @see \Swoole\Thread::getNativeId()
     * @see \Swoole\Thread::$id
     */
    public static function getId(): int
    {
    }

    /**
     * Get information about the threading environment of the process.
     *
     * @return array An array with three keys: "is_main_thread" (whether the call is made from the main thread),
     *               "is_shutdown" (whether the thread system is shutting down), and "thread_num" (the number of
     *               threads currently running, including the main thread).
     * @see \Swoole\Thread::activeCount()
     */
    public static function getInfo(): array
    {
    }

    /**
     * Get the number of threads that are still running, i.e., not yet finished their execution.
     *
     * @return int Number of threads currently running, including the main thread.
     * @since 6.0.2
     */
    public static function activeCount(): int
    {
    }

    /**
     * Yield the current thread, allowing other threads to run.
     *
     * @since 6.0.2
     */
    public static function yield(): void
    {
    }

    /**
     * Set the name of the current thread (the thread the call is made from).
     *
     * On Linux, a thread name can be at most 15 bytes long; a longer name makes the method fail.
     *
     * @param string $name The new name of the thread.
     * @return bool TRUE on success, or FALSE on failure.
     * @see https://linux.die.net/man/3/pthread_setname_np
     */
    public static function setName(string $name): bool
    {
    }

    /**
     * Set CPU affinity of the current thread (the thread the call is made from).
     *
     * This method is available only on operating systems that support CPU affinity, e.g., Linux, FreeBSD, and (since
     * Swoole 6.3.0, the first release with native Windows builds) Windows. It's not available on macOS.
     *
     * @param array<int> $cpu_settings IDs of the CPU cores the thread is allowed to run on, starting from 0. An ID
     *                                 beyond the last CPU core, or (since Swoole 6.2.4) a negative one, makes the
     *                                 method fail with an E_WARNING level error raised; before 6.2.4, a negative ID
     *                                 wasn't rejected, with unpredictable results.
     * @return bool TRUE on success, or FALSE on failure.
     * @see https://linux.die.net/man/3/pthread_setaffinity_np
     */
    public static function setAffinity(array $cpu_settings): bool
    {
    }

    /**
     * Get CPU affinity of the current thread (the thread the call is made from).
     *
     * This method is available only on operating systems that support CPU affinity, e.g., Linux, FreeBSD, and (since
     * Swoole 6.3.0, the first release with native Windows builds) Windows. It's not available on macOS.
     *
     * @return array<int> An array of integers representing the affinity mask of current thread. Despite the return
     *                    type declared, FALSE is returned at run time (with an E_WARNING level error thrown out) when
     *                    the underlying system call fails.
     * @see https://linux.die.net/man/3/pthread_getaffinity_np
     */
    public static function getAffinity(): array
    {
    }

    /**
     * Set scheduling policy and priority of the current thread (the thread the call is made from).
     *
     * Since Swoole 6.2.4, leaving parameter $policy out (or passing -1) keeps the scheduling policy the thread already
     * has and changes its priority only. Before 6.2.4, leaving it out made Swoole ask the operating system for an
     * invalid scheduling policy, so the call always failed; pass both parameters explicitly on older versions.
     *
     * In native Windows builds of Swoole (supported since 6.3.0), parameter $policy is ignored, and $priority is a level
     * from 0 (idle) to 6 (time-critical), with 3 being normal; a value below 0 or above 6 is treated as 0 or 6. The
     * method returns FALSE without raising a warning when Windows refuses the change.
     *
     * @param int $priority The new scheduling priority. What counts as a valid value depends on the scheduling policy
     *                      (and on Windows, it's a level from 0 to 6, as described above).
     * @param int $policy The scheduling policy to use, one of the \Swoole\Thread::SCHED_* constants; -1 (the default)
     *                    keeps the current policy, as described above. Ignored on Windows.
     * @return bool Returns true on success or false on failure.
     * @see \Swoole\Thread::getPriority()
     * @see https://linux.die.net/man/3/pthread_setschedparam
     */
    public static function setPriority(int $priority, int $policy = -1): bool
    {
    }

    /**
     * Get scheduling policy and priority of the current thread (the thread the call is made from).
     *
     * In native Windows builds of Swoole (supported since 6.3.0), the array holds four elements instead of two:
     *   - "policy" and "process_priority_class": the Windows priority class of the whole process (e.g., 0x20 for
     *     NORMAL_PRIORITY_CLASS).
     *   - "thread_priority": the Windows priority level of the thread, from -15 (idle) to 15 (time-critical), with 0
     *     being normal.
     *   - "priority": a single number combining the two, from -20 to 25, with 0 meaning a normal thread in a normal
     *     process.
     * Note that these values aren't on the same scale as the 0 to 6 levels method setPriority() takes on Windows.
     *
     * @return array<string, int> An array with elements "policy" and "priority" (plus two more elements on Windows,
     *                            as described above). Despite the return type declared, FALSE is returned at run time
     *                            (with an E_WARNING level error thrown out) when the underlying system call fails.
     * @see https://learn.microsoft.com/en-us/windows/win32/procthread/scheduling-priorities
     * @see \Swoole\Thread::setPriority()
     * @see https://linux.die.net/man/3/pthread_getschedparam
     */
    public static function getPriority(): array
    {
    }

    /**
     * Get the operating-system-level ID of the current thread (the thread the call is made from).
     *
     * Unlike the ID returned by method getId(), this is the identifier the operating system itself uses for the
     * thread — e.g., the value of the gettid() system call on Linux — which is what shows up in system tools like
     * `top` or `ps`.
     *
     * @return int Native (operating-system-level) ID of the current thread.
     * @see \Swoole\Thread::getId()
     * @see https://man7.org/linux/man-pages/man2/gettid.2.html
     */
    public static function getNativeId(): int
    {
    }
}
