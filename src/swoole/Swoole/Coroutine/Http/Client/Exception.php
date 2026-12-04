<?php

declare(strict_types=1);

namespace Swoole\Coroutine\Http\Client;

/**
 * Thrown by the constructor of \Swoole\Coroutine\Http\Client when it is given an invalid configuration, e.g. an empty
 * host, or (before Swoole 6.2.0, when OpenSSL support was still optional) an "https://" target while Swoole was
 * compiled without OpenSSL support. The helper functions in namespace Swoole\Coroutine\Http (e.g.
 * \Swoole\Coroutine\Http\request()) throw it as well when given an illegal URL or an unsupported scheme.
 *
 * Since Swoole 6.3.0, it's also thrown (with error code SWOOLE_ERROR_INVALID_PARAMS) when the constructor is given a
 * port number below 0 or above 65535, and when the client sends a request (e.g., through method
 * \Swoole\Coroutine\Http\Client::execute(), get(), post(), download(), or upgrade()) with a cookie whose "name=value"
 * pair is longer than 4096 bytes, or whose headers add up to more than 65536 bytes; in the last case, the connection
 * is closed too.
 *
 * @alias This class has an alias of "\Co\Http\Client\Exception" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Swoole\Coroutine\Http\Client
 * @see \Co\Http\Client\Exception
 * @since 4.5.8
 */
class Exception extends \Swoole\Exception
{
}
