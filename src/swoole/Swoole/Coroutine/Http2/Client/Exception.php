<?php

declare(strict_types=1);

namespace Swoole\Coroutine\Http2\Client;

/**
 * Thrown by \Swoole\Coroutine\Http2\Client, in these cases:
 *   - Constructing the client with an empty host, or (since Swoole 6.3.0) with a port number below 0 or above 65535
 *     (error code SWOOLE_ERROR_INVALID_PARAMS).
 *   - Since Swoole 6.3.0, sending a request (method \Swoole\Coroutine\Http2\Client::send()) with a cookie whose
 *     "name=value" pair is longer than 4096 bytes, or whose compressed headers are larger than the biggest frame the
 *     server accepts, in which case the connection is closed too (error code SWOOLE_ERROR_INVALID_PARAMS).
 *   - Failing to send out buffered control frames while another coroutine is writing to the same connection (error
 *     code SWOOLE_ERROR_HTTP2_SEND_CONTROL_FRAME_FAILED).
 *
 * From Swoole 6.2.0 until 6.3.0, the empty host and the control frames were the only two cases.
 *
 * Note that other kinds of misuse don't throw: sending on a client that isn't connected, or going over the allowed
 * number of concurrent streams, simply make the method fail with FALSE returned.
 *
 * @alias This class has an alias of "\Co\Http2\Client\Exception" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Swoole\Coroutine\Http2\Client
 * @see \Co\Http2\Client\Exception
 */
class Exception extends \Swoole\Exception
{
}
