<?php

declare(strict_types=1);

namespace Swoole\Http;

use Swoole\Coroutine\Socket;
use Swoole\SendFile;
use Swoole\WebSocket\Frame;

/**
 * The HTTP response to send back to the client of a Swoole HTTP server.
 *
 * Objects of this class are created by Swoole and passed to the "Request" event callback of a \Swoole\Http\Server
 * (or \Swoole\WebSocket\Server), or to a handler registered through method \Swoole\Coroutine\Http\Server::handle(),
 * together with the \Swoole\Http\Request object being answered. Use methods like status(), header(), and cookie() to
 * build the response, then finish it with method end() (or stream it with write(), or serve a file with sendfile()).
 * A response can be finished once only; after that, method isWritable() returns FALSE.
 *
 * A Response object served by a coroutine HTTP server can also be upgraded to a WebSocket connection (methods
 * upgrade(), push(), and recv()), and a connection can be handed over elsewhere with methods detach() and create().
 *
 * @see \Swoole\Http\Request
 * @see \Swoole\Http\Server
 * @not-serializable Objects of this class cannot be serialized.
 */
class Response
{
    /**
     * File descriptor of the underlying socket connection.
     */
    public int $fd = 0;

    /**
     * The socket object of the underlying connection.
     *
     * It's set only when the response is served by a coroutine HTTP server, or when the Response object is created
     * from a \Swoole\Coroutine\Socket object using method Response::create(); it's NULL otherwise.
     *
     * @see \Swoole\Http\Response::create()
     * @since 4.4.0
     */
    public ?Socket $socket = null;

    /**
     * HTTP headers of the response.
     *
     * It's NULL until method Response::initHeader() is called or a header is set.
     */
    public ?array $header = null;

    /**
     * HTTP cookies of the response, as a list of "Set-Cookie" header values.
     *
     * It's NULL until method Response::initHeader() is called or a cookie is set.
     */
    public ?array $cookie = null;

    /**
     * Trailer fields.
     *
     * Trailer fields can be useful for supplying message integrity checks, digital signatures, delivery metrics, or
     * post-processing status information. They are included at the end of the response message.
     *
     * It's NULL until method Response::initHeader() is called or a trailer is set.
     *
     * @see https://httpwg.org/specs/rfc9110.html#trailer.fields HTTP Semantics (#trailer.fields)
     * @see https://httpwg.org/specs/rfc9112.html#chunked.trailer.section HTTP/1.1 (#chunked.trailer.section)
     */
    public ?array $trailer = null;

    /**
     * Update property $header, $cookie and $trailer to the latest values.
     *
     * This method provides a way to access headers, cookies, and trailers of the HTTP response. When needed, call
     * this method first before accessing property $header, $cookie, and/or $trailer.
     *
     * This method won't work if
     *   - the server has finished processing the request and sending the response, or
     *   - the underlying HTTP connection has been detached.
     *
     * @return bool Return TRUE on success; return FALSE on failure.
     */
    public function initHeader(): bool
    {
    }

    /**
     * Check if the Response object is still writable.
     *
     * The Response object is still writable unless
     *   - the server has finished processing the request and sending the response, or
     *   - the underlying HTTP connection has been detached.
     *
     * Once the Response object is not writable anymore, every method writing to the response (e.g., initHeader(),
     * header(), trailer(), status(), write(), sendfile(), redirect(), and end()) fails and returns FALSE. e.g.,
     * ```php
     * $server = new \Swoole\Http\Server('0.0.0.0', 9501);
     *
     * $server->on('request', function (\Swoole\Http\Request $request, \Swoole\Http\Response $response) {
     *   var_dump($response->isWritable()); // true
     *   $response->end('OK');
     *   var_dump($response->isWritable()); // false
     *   $response->setStatusCode(403);     // This won't work; the method call returns FALSE.
     * });
     *
     * $server->start();
     * ```
     *
     * @return bool TRUE if the response can still be written to; FALSE once the response has been ended, the
     *              connection has been detached, or the object is no longer bound to a live request.
     * @see \Swoole\Http\Response::end()
     * @see \Swoole\Http\Response::detach()
     * @since 4.6.0
     */
    public function isWritable(): bool
    {
    }

    /**
     * Set a cookie.
     *
     * This method is exactly the same as method $this->rawcookie() except that the cookie value will be automatically
     * urlencoded when set.
     *
     * @alias This method has an alias of \Swoole\Http\Response::setCookie().
     * @param Cookie|string $name_or_object The name of the cookie as a string, or a Cookie object. When a Cookie
     *                                      object is given, the rest of the parameters are ignored.
     *                                      Only string values were accepted before Swoole 6.0.0.
     * @param string $value The value of the cookie. When an empty string is given, the cookie is marked as deleted
     *                      (expired immediately).
     * @param int $expires When the cookie expires, as a Unix timestamp. 0 (the default) makes it a session cookie
     *                     that is discarded when the browser is closed.
     * @param string $path The path on the server the cookie applies to.
     * @param string $domain The domain the cookie applies to.
     * @param bool $secure Whether the cookie should only be sent over HTTPS connections.
     * @param bool $httponly Whether the cookie should be inaccessible to client-side JavaScript (i.e., the "HttpOnly"
     *                       attribute).
     * @param string $samesite The "SameSite" attribute of the cookie: one of "Strict", "Lax", or "None". An empty
     *                         string (the default) omits the attribute.
     * @param string $priority The "Priority" attribute of the cookie: one of "Low", "Medium", or "High". An empty
     *                         string (the default) omits the attribute.
     * @param bool $partitioned Specifies whether the cookie should be stored using partitioned storage.
     *                          Available since Swoole 6.0.0; prior versions did not support partitioned storage for cookies.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the response has been finished or
     *              detached, or when the cookie can't be serialized (no name set, an attribute containing illegal
     *              characters, or an expiration year beyond 9999).
     * @see \Swoole\Http\Response::setCookie()
     * @see \Swoole\Http\Response::rawcookie()
     * @see \Swoole\Http\Cookie
     */
    public function cookie(Cookie|string $name_or_object, string $value = '', int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false, string $samesite = '', string $priority = '', bool $partitioned = false): bool
    {
    }

    /**
     * Set a cookie.
     *
     * @alias Alias of method \Swoole\Http\Response::cookie().
     * @param Cookie|string $name_or_object The name of the cookie as a string, or a Cookie object. When a Cookie
     *                                      object is given, the rest of the parameters are ignored.
     *                                      Only string values were accepted before Swoole 6.0.0.
     * @param string $value The value of the cookie. When an empty string is given, the cookie is marked as deleted
     *                      (expired immediately).
     * @param int $expires When the cookie expires, as a Unix timestamp. 0 (the default) makes it a session cookie
     *                     that is discarded when the browser is closed.
     * @param string $path The path on the server the cookie applies to.
     * @param string $domain The domain the cookie applies to.
     * @param bool $secure Whether the cookie should only be sent over HTTPS connections.
     * @param bool $httponly Whether the cookie should be inaccessible to client-side JavaScript (i.e., the "HttpOnly"
     *                       attribute).
     * @param string $samesite The "SameSite" attribute of the cookie: one of "Strict", "Lax", or "None". An empty
     *                         string (the default) omits the attribute.
     * @param string $priority The "Priority" attribute of the cookie: one of "Low", "Medium", or "High". An empty
     *                         string (the default) omits the attribute.
     * @param bool $partitioned Specifies whether the cookie should be stored using partitioned storage.
     *                          Available since Swoole 6.0.0; prior versions did not support partitioned storage for cookies.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the response has been finished or
     *              detached, or when the cookie can't be serialized (no name set, an attribute containing illegal
     *              characters, or an expiration year beyond 9999).
     * @see \Swoole\Http\Response::cookie()
     * @see \Swoole\Http\Cookie
     * @since 4.4.0
     */
    public function setCookie(Cookie|string $name_or_object, string $value = '', int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false, string $samesite = '', string $priority = '', bool $partitioned = false): bool
    {
    }

    /**
     * Set a cookie without urlencoding the cookie value.
     *
     * This method is exactly the same as method $this->cookie() except that the cookie value will not be automatically
     * urlencoded when set.
     *
     * @alias This method has an alias of \Swoole\Http\Response::setRawCookie().
     * @param Cookie|string $name_or_object The name of the cookie as a string, or a Cookie object. When a Cookie
     *                                      object is given, the rest of the parameters are ignored.
     *                                      Only string values were accepted before Swoole 6.0.0.
     * @param string $value The value of the cookie. It must not contain illegal characters (control characters and
     *                      the characters ",", ";", " ", "\t", "\r", "\n", "\013", and "\014"), since the value is not
     *                      urlencoded by this method. When an empty string is given, the cookie is marked as deleted
     *                      (expired immediately).
     * @param int $expires When the cookie expires, as a Unix timestamp. 0 (the default) makes it a session cookie
     *                     that is discarded when the browser is closed.
     * @param string $path The path on the server the cookie applies to.
     * @param string $domain The domain the cookie applies to.
     * @param bool $secure Whether the cookie should only be sent over HTTPS connections.
     * @param bool $httponly Whether the cookie should be inaccessible to client-side JavaScript (i.e., the "HttpOnly"
     *                       attribute).
     * @param string $samesite The "SameSite" attribute of the cookie: one of "Strict", "Lax", or "None". An empty
     *                         string (the default) omits the attribute.
     * @param string $priority The "Priority" attribute of the cookie: one of "Low", "Medium", or "High". An empty
     *                         string (the default) omits the attribute.
     * @param bool $partitioned Specifies whether the cookie should be stored using partitioned storage.
     *                          Available since Swoole 6.0.0; prior versions did not support partitioned storage for cookies.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the response has been finished or
     *              detached, or when the cookie can't be serialized (no name set, an attribute containing illegal
     *              characters, or an expiration year beyond 9999).
     * @see \Swoole\Http\Response::setRawCookie()
     * @see \Swoole\Http\Response::cookie()
     * @see \Swoole\Http\Cookie
     */
    public function rawcookie(Cookie|string $name_or_object, string $value = '', int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false, string $samesite = '', string $priority = '', bool $partitioned = false): bool
    {
    }

    /**
     * Set a cookie without urlencoding the cookie value.
     *
     * @alias Alias of method \Swoole\Http\Response::rawcookie().
     * @param Cookie|string $name_or_object The name of the cookie as a string, or a Cookie object. When a Cookie
     *                                      object is given, the rest of the parameters are ignored.
     * @param string $value The value of the cookie. It must not contain illegal characters (control characters and
     *                      the characters ",", ";", " ", "\t", "\r", "\n", "\013", and "\014"), since the value is not
     *                      urlencoded by this method. When an empty string is given, the cookie is marked as deleted
     *                      (expired immediately).
     * @param int $expires When the cookie expires, as a Unix timestamp. 0 (the default) makes it a session cookie
     *                     that is discarded when the browser is closed.
     * @param string $path The path on the server the cookie applies to.
     * @param string $domain The domain the cookie applies to.
     * @param bool $secure Whether the cookie should only be sent over HTTPS connections.
     * @param bool $httponly Whether the cookie should be inaccessible to client-side JavaScript (i.e., the "HttpOnly"
     *                       attribute).
     * @param string $samesite The "SameSite" attribute of the cookie: one of "Strict", "Lax", or "None". An empty
     *                         string (the default) omits the attribute.
     * @param string $priority The "Priority" attribute of the cookie: one of "Low", "Medium", or "High". An empty
     *                         string (the default) omits the attribute.
     * @param bool $partitioned Specifies whether the cookie should be stored using partitioned storage.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the response has been finished or
     *              detached, or when the cookie can't be serialized (no name set, an attribute containing illegal
     *              characters, or an expiration year beyond 9999).
     * @see \Swoole\Http\Response::rawcookie()
     * @see \Swoole\Http\Cookie
     * @since 6.0.0
     */
    public function setRawCookie(Cookie|string $name_or_object, string $value = '', int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false, string $samesite = '', string $priority = '', bool $partitioned = false): bool
    {
    }

    /**
     * Set HTTP status code.
     *
     * @param int $http_code HTTP status code. For an HTTP/1.x response, when no reason phrase is given, Swoole fills
     *                       in the standard phrase for the status codes it knows, and uses "<code> Unknown Status" for
     *                       any other code. For an HTTP/2 response, the status code is always sent as is.
     * @param string $reason The reason phrase to be used with the provided status code. Optional. Since Swoole 6.3.2,
     *                       a reason phrase holding a carriage return, line feed, or NUL character makes the method
     *                       fail with a warning raised and FALSE returned, leaving the status code unchanged; before
     *                       6.3.2, it was accepted and written into the status line as is.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., if the HTTP connection has been closed or
     *              detached, or the reason phrase holds an invalid character).
     * @alias This method has an alias of \Swoole\Http\Response::setStatusCode().
     * @see \Swoole\Http\Response::setStatusCode()
     */
    public function status(int $http_code, string $reason = ''): bool
    {
    }

    /**
     * Set HTTP status code.
     *
     * @param int $http_code HTTP status code. For an HTTP/1.x response, when no reason phrase is given, Swoole fills
     *                       in the standard phrase for the status codes it knows, and uses "<code> Unknown Status" for
     *                       any other code. For an HTTP/2 response, the status code is always sent as is.
     * @param string $reason The reason phrase to be used with the provided status code. Optional. Since Swoole 6.3.2,
     *                       a reason phrase holding a carriage return, line feed, or NUL character makes the method
     *                       fail with a warning raised and FALSE returned, leaving the status code unchanged; before
     *                       6.3.2, it was accepted and written into the status line as is.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., if the HTTP connection has been closed or
     *              detached, or the reason phrase holds an invalid character).
     * @alias Alias of method \Swoole\Http\Response::status().
     * @see \Swoole\Http\Response::status()
     * @since 4.4.0
     */
    public function setStatusCode(int $http_code, string $reason = ''): bool
    {
    }

    /**
     * Set an HTTP header.
     *
     * Note: since Swoole 6.1.5, setting the "Content-Encoding" header manually turns off Swoole's automatic
     * compression of the response body entirely; the server assumes you have already compressed (encoded) the
     * response body yourself to match the declared encoding. Before 6.1.5, automatic compression was skipped only
     * when the "Content-Encoding" header was set to an empty string.
     *
     * The signature of this method changed in Swoole 6.3.1. It only declares what the method already accepted:
     * Swoole stores the value as given and converts it to a string when sending the response, so an object with a
     * __toString() method worked before 6.3.1 too.
     *   - before: public function header(string $key, string|array $value, bool $format = true): bool
     *   - now:    public function header(string $key, string|array|\Stringable $value, bool $format = true): bool
     *
     * @param string $key Name of the header.
     * @param string|array|\Stringable $value Value(s) of the header. When an array is given, the header is sent
     *                                        multiple times, once for each value in the array.
     * @param bool $format Format (capitalize) the header name or leave it as is.
     *                     For example, HTTP header name "cOntent-tYpe" is converted to "Content-Type" by default.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the header name is longer than 127
     *              bytes, or when the response has been finished or detached already. Since Swoole 6.3.2, a header
     *              name holding a carriage return, line feed, or NUL character is accepted here (TRUE is returned),
     *              and the header is left out with a warning when the response is sent, the same way a header value
     *              holding such a character has always been left out. Before 6.3.2, such a name made this method
     *              fail with a warning raised and FALSE returned.
     * @alias This method has an alias of \Swoole\Http\Response::setHeader().
     * @see \Swoole\Http\Response::setHeader()
     */
    public function header(string $key, string|array|\Stringable $value, bool $format = true): bool
    {
    }

    /**
     * Set an HTTP header.
     *
     * Note: since Swoole 6.1.5, setting the "Content-Encoding" header manually turns off Swoole's automatic
     * compression of the response body entirely; the server assumes you have already compressed (encoded) the
     * response body yourself to match the declared encoding. Before 6.1.5, automatic compression was skipped only
     * when the "Content-Encoding" header was set to an empty string.
     *
     * The signature of this method changed in Swoole 6.3.1. It only declares what the method already accepted:
     * Swoole stores the value as given and converts it to a string when sending the response, so an object with a
     * __toString() method worked before 6.3.1 too.
     *   - before: public function setHeader(string $key, string|array $value, bool $format = true): bool
     *   - now:    public function setHeader(string $key, string|array|\Stringable $value, bool $format = true): bool
     *
     * @param string $key Name of the header.
     * @param string|array|\Stringable $value Value(s) of the header. When an array is given, the header is sent
     *                                        multiple times, once for each value in the array.
     * @param bool $format Format (capitalize) the header name or leave it as is.
     *                     For example, HTTP header name "cOntent-tYpe" is converted to "Content-Type" by default.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the header name is longer than 127
     *              bytes, or when the response has been finished or detached already. Since Swoole 6.3.2, a header
     *              name holding a carriage return, line feed, or NUL character is accepted here (TRUE is returned),
     *              and the header is left out with a warning when the response is sent, the same way a header value
     *              holding such a character has always been left out. Before 6.3.2, such a name made this method
     *              fail with a warning raised and FALSE returned.
     * @alias Alias of method \Swoole\Http\Response::header().
     * @see \Swoole\Http\Response::header()
     * @since 4.4.0
     */
    public function setHeader(string $key, string|array|\Stringable $value, bool $format = true): bool
    {
    }

    /**
     * Add a trailer to the HTTP response.
     *
     * Trailers are sent after the response body, when method Response::end() is called. Since Swoole 6.2.5, over HTTP/2
     * they are also delivered for a response whose body was sent in pieces with method Response::write() and then
     * finished with an end() call carrying no content; before 6.2.5, the stream was marked as finished before the
     * trailers of such a response went out, so clients didn't see them.
     *
     * Since Swoole 6.3.2, a trailer field whose name or value holds a carriage return, line feed, or NUL character is
     * left out with a warning when the trailers are sent (this method itself still returns TRUE for it); before
     * 6.3.2, such a field was sent as is.
     *
     * @param string $key Name of the trailer field. It must be less than 128 bytes in length.
     * @param string|null $value Value of the trailer field. When NULL is given, the field is recorded without a value.
     *                           Although Swoole declares this parameter as a non-nullable string, NULL is accepted at
     *                           runtime.
     * @return bool TRUE on success, or FALSE when failed. Typically, it fails because of one of the following reasons:
     *              - Name of the trailer field is too long.
     *              - The server has finished processing the request and sending the response.
     *              - The underlying HTTP connection has been detached.
     * @see \Swoole\Http\Response::write()
     * @see \Swoole\Http\Response::end()
     */
    public function trailer(string $key, ?string $value): bool
    {
    }

    /**
     * Send a PING frame to the remote peer to check that the connection is still alive.
     *
     * This method works on HTTP/2 connections and, since Swoole 6.1.0, on WebSocket connections as well. On any other
     * kind of connection it fails with an E_WARNING level error.
     *
     * The signature of this method changed in Swoole 6.1.0:
     *   - before: public function ping(): bool
     *   - now:    public function ping(string $data = ''): bool
     *
     * @param string $data Payload to put in the PING frame, which the remote peer is expected to echo back in its PONG
     *                     frame. It is used on WebSocket connections only, and is ignored on HTTP/2 connections. On a
     *                     WebSocket connection it must not exceed 125 bytes, as the WebSocket protocol requires of
     *                     control frames: since Swoole 6.2.4, a longer payload makes the method fail with FALSE
     *                     returned and function \swoole_last_error() reporting SWOOLE_ERROR_WEBSOCKET_PACK_FAILED
     *                     (before 6.2.4, an invalid frame was sent out instead).
     * @return bool Return TRUE on success; return FALSE when failed, or when the connection is neither an HTTP/2 nor a
     *              WebSocket connection.
     * @see \Swoole\Http\Response::disconnect()
     * @see \Swoole\Coroutine\Http2\Client::ping()
     */
    public function ping(string $data = ''): bool
    {
    }

    /**
     * Close a WebSocket connection by sending a close frame to the client first.
     *
     * Unlike method \Swoole\Http\Response::close(), which drops the underlying connection right away, this method
     * performs the closing handshake the WebSocket protocol asks for: it tells the client why the connection is going
     * away, and only then closes it. The connection is closed regardless of whether the close frame could be sent.
     *
     * This method works only on a WebSocket connection served by \Swoole\Coroutine\Http\Server; it fails with an
     * E_WARNING level error otherwise.
     *
     * @param int $code Close status code telling the client why the connection is being closed. Swoole defines the
     *                  status codes of the WebSocket protocol as SWOOLE_WEBSOCKET_CLOSE_* constants.
     * @param string $reason A short, human-readable explanation of why the connection is being closed. It must not
     *                       exceed 123 bytes (125 bytes before Swoole 6.3.0, which let the close frame go beyond the
     *                       125-byte payload limit the WebSocket protocol sets for control frames, since the 2-byte
     *                       status code counts too); a longer reason makes the method fail with a warning raised and
     *                       FALSE returned, without sending a close frame or closing the connection.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., the connection is not a WebSocket connection,
     *              or the close frame could not be sent).
     * @see \Swoole\Http\Response::close()
     * @see \Swoole\Http\Response::ping()
     * @see \Swoole\WebSocket\Server::disconnect()
     * @see SWOOLE_WEBSOCKET_CLOSE_NORMAL
     * @since 6.1.0
     */
    public function disconnect(int $code = SWOOLE_WEBSOCKET_CLOSE_NORMAL, string $reason = ''): bool
    {
    }

    /**
     * Send a GOAWAY frame to the remote peer.
     *
     * This method works only when the HTTP/2 protocol is used.
     *
     * After the GOAWAY frame is sent, the server stops accepting new streams on the connection, and closes the
     * connection once every stream still open on it has ended. Since Swoole 6.3.2, that's the case however a stream
     * ends (e.g., also when the client resets it), and the connection is closed right away when no stream is open at
     * all. Before 6.3.2, the connection was closed only when the last open stream finished with a response sent by
     * method end() (or by the static file handler); when it ended any other way (e.g., with method sendfile(), or
     * reset by the client), or when no stream was open at all, the connection stayed open.
     *
     * @param int $error_code An HTTP2 error code that contains the reason for closing the connection. HTTP2 error codes are defined as SWOOLE_HTTP2_ERROR_* constants.
     * @param string $debug_data Additional debug data to send to the remote peer. Although Swoole declares this
     *                           parameter as a non-nullable string, NULL is accepted at run time too. Since Swoole
     *                           6.3.0, debug data that doesn't fit in a single frame of the largest size the client
     *                           accepts (16,384 bytes unless the client allows more, of which the GOAWAY frame itself
     *                           takes 8 bytes) makes the method fail with a warning raised and FALSE returned, without
     *                           sending anything; before 6.3.0, such an oversized frame was sent anyway.
     * @return bool TRUE on success or FALSE on failure.
     * @see \Swoole\Coroutine\Http2\Client::goaway()
     */
    public function goaway(int $error_code = SWOOLE_HTTP2_ERROR_NO_ERROR, string $debug_data = ''): bool
    {
    }

    /**
     * Send a chunk of the response body to the client using chunked transfer encoding.
     *
     * The first call sends the HTTP headers with header "Transfer-Encoding: chunked" included; each call (including
     * the first one) sends one chunk of the response body. Content compression is turned off as soon as this method
     * is used. Call method Response::end() afterwards to finish the response.
     *
     * On an HTTP/2 connection, each call sends one DATA frame instead, since the HTTP/2 protocol has no chunked
     * transfer encoding. When called outside a coroutine (e.g., with server option "enable_coroutine" turned off),
     * this method can't wait for the client to accept more data, so since Swoole 6.3.1 it either sends the whole
     * chunk or returns FALSE without sending any part of it. When the client hasn't allowed enough data yet (HTTP/2
     * flow control), FALSE is returned with swoole_last_error() reporting SWOOLE_ERROR_OUTPUT_SEND_YIELD, and the same
     * chunk can safely be written again later. Inside a coroutine, the method waits for the client instead.
     *
     * Unlike method Response::end(), which sends the whole response body in one single write, this method allows
     * sending a response body of any size; each chunk itself is still subject to server option "buffer_output_size"
     * (or "output_buffer_size").
     *
     * @param string $content The chunk of data to be sent. It must not be empty.
     * @return bool Return TRUE on success, or FALSE when failed.
     * @see \Swoole\Http\Response::end()
     * @see \Swoole\Constant::OPTION_BUFFER_OUTPUT_SIZE
     * @see \Swoole\Constant::OPTION_OUTPUT_BUFFER_SIZE
     */
    public function write(string $content): bool
    {
    }

    /**
     * Send the HTTP response to the client, and finish processing the request.
     *
     * The end() method can be called once only. To send data to the client multiple times, call the method write() instead.
     *
     * If the end() method has never been called when the Response object is destructed, and the response hasn't been
     * detached, Swoole finishes the response automatically, as if end() were called with no content. In that case,
     * status code 500 is used when no status code has been set explicitly.
     *
     * If the request doesn't allow the connection to be kept alive (e.g., an HTTP/1.0 request without header
     * "Connection: keep-alive", or a request carrying header "Connection: close"), the connection is closed after the
     * response is sent.
     *
     * The response body is sent in one single write; for a server running in SWOOLE_PROCESS mode, its size is limited
     * by option "buffer_output_size" (or "output_buffer_size") of the server, which defaults to 4294967295 bytes. If
     * the content is larger than the buffer size, the end() method will return FALSE. There are a few solutions to
     * address the issue:
     *   - Put the content in a file, and use method Response::sendfile() instead.
     *   - Send the content as chunks using method Response::write().
     *   - Set option "buffer_output_size" (or "output_buffer_size") of the server to a larger value.
     *
     * @param string|null $content The content to be sent to the client. If method Response::write() has been called
     *                             before, the content is sent as the last chunk of the response body.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., when the content is larger than the output buffer
     *              as described above, or, since Swoole 6.2.4, when the trailer headers of a chunked response can't be
     *              sent; before 6.2.4, that last failure went unreported and TRUE was returned).
     * @see \Swoole\Http\Response::sendfile()
     * @see \Swoole\Http\Response::write()
     * @see \Swoole\Constant::OPTION_BUFFER_OUTPUT_SIZE
     * @see \Swoole\Constant::OPTION_OUTPUT_BUFFER_SIZE
     */
    public function end(?string $content = null): bool
    {
    }

    /**
     * Send a file (or part of it) as the body of the HTTP response, and finish processing the request.
     *
     * The file is sent directly from disk without being loaded into PHP memory first, so this method is the preferred
     * way to serve files of any size. Header "Content-Type" is set based on the file extension automatically, unless
     * it has been set explicitly. This method can't be used after method Response::write(); use one or the other.
     *
     * The signature of this method changed in Swoole 6.3.0:
     *   - before: public function sendfile(string $filename, int $offset = 0, int $length = 0): bool
     *   - now:    public function sendfile(SendFile|string $filename, int $offset = 0, int $length = 0, bool $delete_file = false): bool
     *
     * Since Swoole 6.3.0, the file can also be described by a \Swoole\SendFile object, passed in place of the file
     * name; in that case, no argument may follow it (a \ValueError is thrown otherwise), and the offset, the length,
     * and whether to delete the file are taken from the properties of the object, e.g.,
     * ```php
     * $file = new Swoole\SendFile('/tmp/report-1234.csv');
     * $file->deleteAfterSend = true;
     * $response->sendfile($file);
     * ```
     *
     * @param SendFile|string $filename Path to the file to send, or (since Swoole 6.3.0) a \Swoole\SendFile object
     *                                  describing it. It must be a regular file, and the path must not be empty. A path
     *                                  containing null bytes makes this method throw a \ValueError.
     * @param int $offset Offset in bytes from the beginning of the file where the data to send starts. Default is 0
     *                    (from the beginning of the file).
     * @param int $length Number of bytes to send. Default is 0, meaning everything from the offset to the end of the
     *                    file.
     * @param bool $delete_file Whether to delete the file once Swoole is done with it, i.e., once it has been sent, or
     *                          once the connection has gone away before then (since Swoole 6.3.0). When this method
     *                          fails before sending anything (e.g., the file is not a regular file), the file is left
     *                          untouched.
     * @return bool Return TRUE on success; return FALSE when failed, e.g., when the file doesn't exist or is not a
     *              regular file, when the offset/length given exceeds the size of the file, when chunked transfer
     *              encoding is in use (method Response::write() has been called), when the response has been
     *              finished or detached, or (since Swoole 6.3.0, with a warning) when the offset or the length given
     *              is negative.
     * @see \Swoole\Http\Response::end()
     * @see \Swoole\Http\Response::write()
     * @see \Swoole\SendFile
     */
    public function sendfile(SendFile|string $filename, int $offset = 0, int $length = 0, bool $delete_file = false): bool
    {
    }

    /**
     * Redirect the client to another URL.
     *
     * This method sets HTTP header "Location", then calls method Response::end() internally. Therefore, the response
     * is finished after this call, and methods like Response::write() and Response::end() won't work anymore.
     *
     * @param string $location The redirect location.
     * @param int $http_code HTTP status code. Default is 302.
     * @return bool Returns true on success or false on failure.
     * @see \Swoole\Http\Response::end()
     * @see \Swoole\Http\Response::isWritable()
     */
    public function redirect(string $location, int $http_code = 302): bool
    {
    }

    /**
     * Detach the underlying HTTP connection from the Response object.
     *
     * Once detached, the Response object is not writable anymore, and Swoole neither sends the response (not even when
     * the Response object is destructed) nor closes the connection. The connection is left open, so that the response
     * can be sent later on, and somewhere else, by
     *   - creating a new Response object bound to the same connection using method Response::create(),
     *   - sending raw data over the connection using method Server::send(), or
     *   - sending raw data over the \Swoole\Coroutine\Socket object held by property $socket (coroutine HTTP servers).
     *
     * @return bool Return TRUE on success, or FALSE when the response has been finished or detached already.
     * @see \Swoole\Http\Response::create()
     * @see \Swoole\Http\Response::isWritable()
     * @see \Swoole\Server::send()
     */
    public function detach(): bool
    {
    }

    /**
     * Create a Response object bound to an existing connection.
     *
     * This method is used together with method Response::detach(), to send the HTTP response of a detached connection
     * from somewhere else (e.g., from a task worker). It can be called in the following ways:
     *   - \Swoole\Http\Response::create(\Swoole\Server $server, int $fd);
     *   - \Swoole\Http\Response::create(\Swoole\Coroutine\Socket $socket);
     *   - \Swoole\Http\Response::create([\Swoole\Server $server, \Swoole\Http\Request $request], int $fd);
     *   - \Swoole\Http\Response::create([\Swoole\Coroutine\Socket $socket, \Swoole\Http\Request $request]);
     *   - \Swoole\Http\Response::create(int $fd);
     *
     * When a \Swoole\Http\Request object is given, the new Response object is bound to the HTTP context of that
     * request; otherwise a brand-new HTTP context is created, with keep-alive turned on.
     *
     * @param int|array|object $server A \Swoole\Server object, a \Swoole\Coroutine\Socket object, one of the two
     *                                 paired with a \Swoole\Http\Request object as a two-element array, or the session
     *                                 ID of a connection of the current server. Passing an object of any other type
     *                                 triggers a warning and makes the method call fail. Although Swoole declares this
     *                                 parameter as optional (with -1 as the default value), it is actually required:
     *                                 calling the method without it fails at run time.
     * @param int $fd Session ID of the connection. It is required when a \Swoole\Server object is given, and must
     *                reference an established connection of that server; it is ignored when a
     *                \Swoole\Coroutine\Socket object is given, since the file descriptor is read from the socket.
     * @return Response|false The HTTP response object created, or false on failure.
     * @throws \Swoole\Exception Since Swoole 6.3.0, when the \Swoole\Http\Request object given has no HTTP context
     *                           attached (e.g., it was created with the "new" operator instead of by Swoole), or when
     *                           only a session ID is given while no server is running in the current process.
     *                           Since Swoole 6.3.1, also when the \Swoole\Http\Request object given is already
     *                           bound to a Response object (e.g., by an earlier call to this method), with the
     *                           exception code set to SWOOLE_ERROR_INVALID_PARAMS; before 6.3.1, the new Response
     *                           object replaced the old one, which could crash the process later on.
     * @see \Swoole\Http\Response::detach()
     * @see \Swoole\Server::send()
     */
    public static function create(int|array|object $server = -1, int $fd = -1): Response|false
    {
    }

    /**
     * Upgrade the HTTP connection to the WebSocket protocol by performing a handshake with the client.
     *
     * This method is supported by coroutine HTTP servers only; it fails on asynchronous HTTP servers.
     *
     * @return bool Returns true on success or false on failure.
     * @see \Swoole\Http\Response::push()
     * @see \Swoole\Http\Response::recv()
     * @since 4.4.0
     */
    public function upgrade(): bool
    {
    }

    /**
     * Send data to the client over the attached WebSocket connection.
     *
     * This method works only when the connection has been upgraded to the WebSocket protocol using method
     * Response::upgrade(), which in turn is supported by coroutine HTTP servers only.
     *
     * @param Frame|string $data Data to be sent to the client. When a \Swoole\WebSocket\Frame object is given,
     *                           parameters $opcode and $flags are ignored, and the properties of the frame are used
     *                           instead.
     * @param int $opcode Type of the WebSocket frame, defined as SWOOLE_WEBSOCKET_OPCODE_* constants. It defaults to
     *                    SWOOLE_WEBSOCKET_OPCODE_TEXT, and can't be greater than SWOOLE_WEBSOCKET_OPCODE_PONG.
     * @param int $flags A bitmask of the SWOOLE_WEBSOCKET_FLAG_* constants. It defaults to SWOOLE_WEBSOCKET_FLAG_FIN,
     *                   marking the frame as the final fragment of a message.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., since Swoole 6.2.4, when a control frame
     *              (close, ping, or pong) carries more than 125 bytes of payload, which the WebSocket protocol
     *              forbids). A control frame is always sent marked final, whatever $flags says.
     * @see \Swoole\Http\Response::upgrade()
     * @see \Swoole\WebSocket\Frame
     * @since 4.4.0
     */
    public function push(Frame|string $data, int $opcode = SWOOLE_WEBSOCKET_OPCODE_TEXT, int $flags = SWOOLE_WEBSOCKET_FLAG_FIN): bool
    {
    }

    /**
     * Receive data from the attached WebSocket connection.
     *
     * Like method Response::push(), this method works only when the connection has been upgraded to the WebSocket
     * protocol using method Response::upgrade().
     *
     * Since Swoole 6.2.7, a compressed message that would grow larger than setting "package_max_length" once
     * decompressed is rejected: FALSE is returned, with function swoole_last_error() reporting
     * SWOOLE_ERROR_PROTOCOL_ERROR and a warning written to Swoole's log.
     *
     * Since Swoole 6.3.0, a message sent in several frames whose combined size is larger than setting
     * "package_max_length" is rejected too: FALSE is returned, with function swoole_last_error() reporting
     * SWOOLE_ERROR_PACKAGE_LENGTH_TOO_LARGE.
     *
     * Since Swoole 6.3.2, a frame that sets a reserved header bit the connection didn't agree on is rejected as well
     * (FALSE is returned, with function swoole_last_error() reporting SWOOLE_ERROR_PROTOCOL_ERROR): bits RSV2 and RSV3
     * are never accepted, and the bit marking a compressed message (RSV1) is accepted only on the first frame of a text
     * or binary message, and only when compression ("permessage-deflate") was agreed on while upgrading the connection.
     * A frame whose opcode the WebSocket protocol doesn't define is rejected the same way; before 6.3.2, it was
     * returned as a Frame object. Also since 6.3.2, this kind of rejection (any malformed frame or message, including
     * the cases above) closes the connection, so that no later frame is processed; before 6.3.2, the connection stayed
     * open.
     *
     * @param float $timeout Timeout in seconds. -1 means never timeout; 0 means to use the default value of option "socket_read_timeout".
     * @return Frame|string|false
     *                            Returns a \Swoole\WebSocket\Frame object when succeeds.
     *                            Returns an empty string when the HTTP connection is closed.
     *                            Returns FALSE when error happens. Use function \swoole_last_error() to get error code.
     * @see \Swoole\Constant::OPTION_SOCKET_READ_TIMEOUT
     * @see \Swoole\WebSocket\Frame
     * @see \swoole_last_error()
     */
    public function recv(float $timeout = 0): Frame|string|false
    {
    }

    /**
     * Close the underlying connection immediately.
     *
     * The connection is dropped right away, with no protocol-level goodbye of any kind. On a WebSocket connection,
     * consider method \Swoole\Http\Response::disconnect() instead, which performs the closing handshake the WebSocket
     * protocol asks for before closing the connection.
     *
     * @return bool Returns TRUE on success; returns FALSE when the connection has been closed already, or when closing
     *              the underlying connection fails.
     * @see \Swoole\Http\Response::disconnect()
     */
    public function close(): bool
    {
    }

    /**
     * Internal helper that sends a static file (one matched by server option "document_root") over an HTTP/2
     * connection of a \Swoole\Http\Server. It's called by Swoole itself; it isn't meant to be called from PHP code.
     *
     * @param Request $request The request asking for the static file.
     * @since 6.3.0
     */
    private function sendStaticFile(Request $request): void
    {
    }

    /**
     * Internal helper that sends the response body given over an HTTP/2 connection and finishes the response. It's
     * called by Swoole itself (e.g., from method end()); it isn't meant to be called from PHP code.
     *
     * @param string $content The response body to send.
     * @since 6.3.0
     */
    private function sendHttp2Response(string $content): void
    {
    }

    /**
     * Internal helper that sends a file (or part of it) as the response body over an HTTP/2 connection. It's called by
     * Swoole itself (e.g., from method sendfile()); it isn't meant to be called from PHP code.
     *
     * @param string $file Path of the file to send.
     * @param int $offset Offset in bytes from the beginning of the file where the data to send starts.
     * @param int $length Number of bytes to send.
     * @since 6.3.0
     */
    private function sendHttp2File(string $file, int $offset, int $length): void
    {
    }
}
