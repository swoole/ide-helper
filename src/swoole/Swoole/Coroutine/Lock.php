<?php

declare(strict_types=1);

namespace Swoole\Coroutine;

/**
 * This Lock class provides a way to synchronize concurrent coroutines.
 *
 * Objects of this class can be used only inside a coroutine.
 *
 * Since Swoole 6.1.0, this class exposes only three methods, __construct(), lock(), and unlock(), matching the
 * simplified \Swoole\Lock API. Method trylock() was removed in that release; call lock(LOCK_EX | LOCK_NB) instead.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @see \Swoole\Lock Use this instead when using locks across processes.
 * @see https://www.php.net/manual/en/function.flock.php The built-in PHP function that method \Swoole\Coroutine\Lock::lock() is modeled after.
 * @since 6.0.1
 */
class Lock
{
    /**
     * The error code of the last failed lock() or unlock() call. This class has no timeout, so unlike \Swoole\Lock's
     * errCode, this is never ETIMEDOUT. It's EBUSY when a non-blocking attempt couldn't get the lock, and
     * SWOOLE_ERROR_CO_OUT_OF_COROUTINE when called outside of a coroutine. Since Swoole 6.3.0, it's EPERM when unlock()
     * is called by a coroutine that doesn't hold the lock. When waiting for the lock fails, it's
     * SWOOLE_ERROR_CO_CANCELED if the waiting coroutine was cancelled (when Swoole re-checks the lock periodically),
     * or an error number reported by the operating system (when Swoole is built with Linux io_uring support and
     * relies on it to be notified once the lock is released, instead of periodically re-checking). It starts as 0,
     * and is updated only when a call fails; a later successful call does NOT reset it back to 0.
     */
    public int $errCode = 0;

    /**
     * Construct a coroutine lock object.
     *
     * The constructor can only be called once per object; calling it a second time throws an \Error.
     *
     * @param bool $shared Whether to keep the state of the lock in a piece of shared memory reserved by Swoole, so
     *                     that the lock keeps working between the current process and processes forked from it
     *                     afterwards. When FALSE (the default), the lock lives in memory private to the current
     *                     process only.
     * @throws \Error When the constructor is called more than once on the same object.
     */
    public function __construct(bool $shared = false)
    {
    }

    /**
     * Acquire the lock.
     *
     * If the lock is already held by another coroutine, this method suspends the current coroutine until the lock is
     * released, unless LOCK_NB is passed.
     *
     * The lock is reentrant within a single coroutine: when the calling coroutine already holds the lock, the call
     * returns TRUE right away without waiting. Since Swoole 6.3.0, such repeated calls are counted: the lock is
     * released only after method unlock() has been called once for every successful lock() call. Before Swoole 6.3.0,
     * repeated calls weren't counted, and a single call to method unlock() released the lock no matter how many times
     * it was acquired.
     *
     * The signature of this method changed in Swoole 6.1.0:
     *   - before: public function lock(): bool
     *   - now:    public function lock(int $operation = LOCK_EX): bool
     *
     * Parameter $operation is built from the same constants PHP's built-in flock() function uses:
     *   - LOCK_EX: an exclusive lock, meaning no other coroutine may hold the lock at the same time. This is the
     *     default, and the only kind of lock this class supports.
     *   - LOCK_NB: added to the above (LOCK_EX | LOCK_NB) to make the call return right away instead of suspending the
     *     coroutine when the lock isn't available.
     *
     * Unlike method \Swoole\Lock::lock(), this method takes no timeout, since this class only supports exclusive locks
     * that are either waited on indefinitely or not waited on at all.
     *
     * The new parameter covers what the removed method trylock() used to do, e.g.,
     *
     * ```php
     * $lock = new Swoole\Coroutine\Lock();
     * $lock->lock();                     // Wait as long as needed (what lock() did before Swoole 6.1.0).
     * $lock->lock(LOCK_EX | LOCK_NB);    // Never wait; return immediately (what trylock() used to do).
     * ```
     *
     * When Swoole can't ask the operating system to signal it once the lock is released (which requires Linux io_uring
     * support), a waiting coroutine instead re-checks the lock periodically, doubling the pause between checks each
     * time. Prior to Swoole 6.1.7, this pause grew without limit, so under contention a coroutine could take
     * increasingly long to notice that the lock had been freed; since Swoole 6.1.7, the pause between checks is capped
     * at 0.1 second.
     *
     * @param int $operation What kind of lock to acquire, as described above.
     * @return bool TRUE when the lock was acquired, FALSE otherwise (the lock was held by another coroutine and LOCK_NB
     *              was used, the method was called outside of a coroutine, or the calling coroutine got cancelled
     *              while waiting for the lock).
     * @see \Swoole\Coroutine\Lock::unlock()
     * @see https://www.php.net/manual/en/function.flock.php
     */
    public function lock(int $operation = LOCK_EX): bool
    {
    }

    /**
     * Release the lock.
     *
     * Since Swoole 6.3.0, only the coroutine holding the lock can release it: a call from any other coroutine fails,
     * with property $errCode set to EPERM. And when the holder acquired the lock several times (see method lock()),
     * the lock is released only by the last of the matching unlock() calls; the earlier ones just return TRUE. Before
     * Swoole 6.3.0, the lock was released no matter which coroutine called this method, and a single call released it.
     * Calling it while the lock isn't held does nothing, and returns TRUE.
     *
     * @return bool TRUE on success, FALSE on failure (when called outside of a coroutine, or, since Swoole 6.3.0, when
     *              called by a coroutine that doesn't hold the lock).
     * @see \Swoole\Coroutine\Lock::lock()
     */
    public function unlock(): bool
    {
    }
}
