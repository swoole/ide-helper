<?php

declare(strict_types=1);

namespace Swoole\Coroutine;

/**
 * The exception thrown inside a coroutine that is cancelled through method \Swoole\Coroutine::cancel($cid, true).
 *
 * Catching it gives the coroutine a chance to release whatever it holds (open files, database connections, and so on)
 * before it stops, e.g.,
 *
 * ```php
 * $cid = Swoole\Coroutine::create(function () {
 *     try {
 *         while (true) {
 *             Swoole\Coroutine::sleep(0.1);
 *         }
 *     } catch (Swoole\Coroutine\CanceledException $e) {
 *         echo "cancelled; releasing resources here\n";
 *     }
 * });
 * Swoole\Coroutine::sleep(0.3);
 * Swoole\Coroutine::cancel($cid, true);
 * ```
 *
 * Note that this exception is thrown only when the second argument of method \Swoole\Coroutine::cancel() is TRUE. A
 * plain \Swoole\Coroutine::cancel($cid) call cancels the coroutine without throwing anything. Since Swoole 6.3.0, the
 * reason passed as the third argument of that method can be read through method getReason(); Swoole also throws this
 * exception itself in a request coroutine of an HTTP/2 server whose client resets the stream, when server option
 * "http2_cancel_on_stream_reset" is enabled.
 *
 * @see \Swoole\Coroutine::cancel()
 * @see \Swoole\Server::set() For server option "http2_cancel_on_stream_reset".
 * @since 6.1.0
 */
final class CanceledException extends \Exception
{
    /**
     * Why the coroutine was cancelled: the $reason passed to method \Swoole\Coroutine::cancel(), or NULL when none
     * was given. Read it through method getReason().
     *
     * @var mixed
     * @since 6.3.0
     */
    private $reason;

    /**
     * Get the reason why the coroutine was cancelled.
     *
     * When Swoole itself cancels a request coroutine because the HTTP/2 client reset the stream (with server option
     * "http2_cancel_on_stream_reset" enabled), the reason is an array with keys "session_id", "stream_id", "code" (the
     * HTTP/2 error code sent by the client), and "message" ("HTTP2 Stream Reset").
     *
     * @return mixed The $reason passed to method \Swoole\Coroutine::cancel(), or NULL when none was given.
     * @see \Swoole\Coroutine::cancel()
     * @since 6.3.0
     */
    public function getReason(): mixed
    {
    }
}
