<?php

declare(strict_types=1);

namespace Swoole\Http2;

/**
 * An HTTP/2 request.
 *
 * Objects of this class describe an HTTP/2 request to be sent out through method
 * \Swoole\Coroutine\Http2\Client::send(): create an object, set its public properties, and pass it to that method.
 * The class has no methods, and Swoole never creates objects of this class itself.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @see \Swoole\Coroutine\Http2\Client::send()
 */
class Request
{
    /**
     * Request path (with an optional query string), used as the ":path" pseudo-header of the request. When empty,
     * "/" is used.
     */
    public string $path = '/';

    /**
     * Request method (e.g., "GET" or "POST"), used as the ":method" pseudo-header of the request. When empty, "GET"
     * is used.
     */
    public string $method = 'GET';

    /**
     * Request headers, as an array of header names mapping to values. NULL until assigned.
     *
     * Header names are converted to lowercase when sent. Entries whose name starts with ":" (pseudo-headers, which
     * Swoole builds from the other properties) or whose value is NULL are skipped. A "host" header is sent as the
     * ":authority" pseudo-header; without one, the host the client connected to is used (followed by ":" and the port
     * when that isn't 80 for plain connections or 443 for SSL/TLS ones). Since Swoole 6.3.2, a client connected over
     * a Unix domain socket uses "localhost" in that case, since a socket path isn't a valid host name; before 6.3.2,
     * it used the socket path the same way as a host name.
     */
    public ?array $headers = null;

    /**
     * Cookies to send with the request, as an array of cookie names mapping to values. NULL until assigned.
     *
     * Each cookie is sent as a "cookie" header of its own, with its value URL-encoded; entries whose value is NULL are
     * skipped.
     *
     * @see \Swoole\Coroutine\Http2\Client::send() For the exception thrown (since Swoole 6.3.0) when a cookie is
     *      too large.
     */
    public ?array $cookies = null;

    /**
     * Request body.
     *
     * It can be either a string (sent as is) or an array of form fields; an array is sent URL-encoded, with request
     * header "content-type" set to "application/x-www-form-urlencoded" automatically. When left empty and property
     * $pipeline is FALSE, the request is sent without a body.
     */
    public string|array $data = '';

    /**
     * When TRUE, the request is sent in streaming (pipeline) mode: the request is not marked as finished after
     * method \Swoole\Coroutine\Http2\Client::send() returns, so more body data can be written to the stream with
     * method \Swoole\Coroutine\Http2\Client::write().
     *
     * @see \Swoole\Coroutine\Http2\Client::write()
     */
    public bool $pipeline = false;

    /**
     * When TRUE, the response to this request is handed back piece by piece as its data arrives — by method
     * \Swoole\Coroutine\Http2\Client::recv() as well as by \Swoole\Coroutine\Http2\Client::read() — instead of
     * being buffered until the whole response ends. This only makes a difference for responses the server streams
     * over multiple DATA frames.
     *
     * @since 5.1.0
     * @see \Swoole\Coroutine\Http2\Client::recv()
     * @see \Swoole\Coroutine\Http2\Client::read()
     */
    public bool $usePipelineRead = false;
}
