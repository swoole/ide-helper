<?php

declare(strict_types=1);

namespace Swoole;

/**
 * The error thrown out when an unrecoverable error happens inside Swoole.
 *
 * This class is used by the Swoole core only; it's never thrown out on behalf of user code. Examples of such errors
 * are calling a coroutine API outside of a coroutine, forking a process inside a coroutine, and failing to allocate
 * memory for the stack of a new coroutine.
 *
 * Objects of this class can't be caught: right after one is thrown, Swoole prints it out as a PHP fatal error and
 * terminates the process with exit status 255 (inside a thread created by \Swoole\Thread, only that thread is
 * stopped). From Swoole 6.1.0 until 6.3.0, there was one catchable case: turning
 * on option "print_backtrace_on_error" (e.g., through method \Swoole\Coroutine::set()) on a build of Swoole that
 * doesn't support backtraces threw an ordinary, catchable error of this class. Since Swoole 6.3.0, that case throws a
 * \Swoole\Exception instead (with error code SWOOLE_ERROR_INVALID_PARAMS).
 *
 * @since 4.4.0
 */
class Error extends \Error
{
}
