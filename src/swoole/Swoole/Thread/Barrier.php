<?php

declare(strict_types=1);

namespace Swoole\Thread;

/**
 * A synchronization mechanism that allows multiple threads to wait at a barrier point until the specified number of
 * threads has reached the barrier.
 *
 * Once the required number of threads has arrived, all threads are released simultaneously.
 *
 * This class is available only when PHP is compiled with Zend Thread Safety (ZTS) enabled and Swoole is installed with
 * the "--enable-swoole-thread" configuration option.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @since 6.0.0
 */
final class Barrier
{
    /**
     * Initializes a new barrier with a specified thread count.
     *
     * The constructor can only be called once per object; calling it a second time throws an \Error.
     *
     * @param int $count The number of threads required to meet at the barrier before they can proceed.
     *                   This value must be greater than 1.
     * @throws \Swoole\Exception When $count is less than 2.
     */
    public function __construct(int $count)
    {
    }

    /**
     * Blocks the current thread until the specified number of threads (provided in the constructor)
     * have invoked this method.
     *
     * Once all threads have called this method, the barrier is lifted, and all waiting threads proceed.
     *
     * Whether the same barrier can be used for more than one round depends on the platform:
     *   - Where POSIX thread barriers are available (e.g., Linux), the barrier resets itself once it's lifted, so the
     *     same object can be used again for the next round of threads.
     *   - Elsewhere (e.g., macOS, FreeBSD/OpenBSD/NetBSD, and Windows), Swoole uses its own fallback, which checks the
     *     barrier about every 10 milliseconds and works for a single round only: once the barrier has been lifted, any
     *     later call to this method blocks forever. Create a new barrier for each round there.
     *
     * @see https://man7.org/linux/man-pages/man3/pthread_barrier_wait.3p.html pthread_barrier_wait(3p), which this
     *      method is based on where it's available.
     */
    public function wait(): void
    {
    }
}
