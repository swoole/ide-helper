<?php

declare(strict_types=1);

namespace Swoole\Http2;

/**
 * An HTTP/2 response.
 *
 * Objects of this class are created by Swoole and returned by methods \Swoole\Coroutine\Http2\Client::recv() and
 * \Swoole\Coroutine\Http2\Client::read(); they are not meant to be created directly in PHP code. The class has no
 * methods; all response information is exposed through its public properties.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @see \Swoole\Coroutine\Http2\Client::recv()
 * @see \Swoole\Coroutine\Http2\Client::read()
 */
class Response
{
    /**
     * ID of the HTTP/2 stream that the response belongs to. It matches the stream ID returned by the
     * \Swoole\Coroutine\Http2\Client::send() call that sent the corresponding request.
     *
     * @see \Swoole\Coroutine\Http2\Client::send()
     */
    public int $streamId = 0;

    /**
     * HTTP/2 error code of the stream (one of the SWOOLE_HTTP2_ERROR_* constant values), set when the server terminates
     * the stream before its response is complete; it stays 0 otherwise.
     *
     * Since Swoole 6.3.1, when the server terminates a stream with an RST_STREAM frame, or refuses it in a GOAWAY
     * frame, method \Swoole\Coroutine\Http2\Client::recv() returns a response for that stream with this property set to
     * the error code, and property $statusCode set to SWOOLE_HTTP_CLIENT_ESTATUS_SERVER_RESET. From Swoole 4.4.0 to
     * 6.3.0, this property was never updated by Swoole, and such a stream was discarded quietly with no response handed
     * back at all.
     *
     * Since Swoole 6.3.2, the same happens when the client itself resets a stream because the server broke the HTTP/2
     * protocol on it: e.g., the response body is longer or shorter than its "content-length" header says, the response
     * headers are malformed, or the server sends an invalid WINDOW_UPDATE frame for the stream. This property is then
     * set to SWOOLE_HTTP2_ERROR_PROTOCOL_ERROR (or SWOOLE_HTTP2_ERROR_FLOW_CONTROL_ERROR for a window that would grow
     * too large). Before 6.3.2, a body not matching "content-length" was accepted as is.
     */
    public int $errCode = 0;

    /**
     * HTTP status code of the response (e.g., 200), taken from the ":status" pseudo-header sent by the server. It
     * stays 0 when no response headers have been received yet (e.g., on an individual piece of a streamed response
     * that carries body data only). Since Swoole 6.3.1, it's SWOOLE_HTTP_CLIENT_ESTATUS_SERVER_RESET (-3) when the
     * server terminated the stream before the response was complete, and since Swoole 6.3.2, also when the client
     * reset the stream because of a protocol error in the response (see property $errCode).
     *
     * @see \Swoole\Http2\Response::$errCode
     */
    public int $statusCode = 0;

    /**
     * TRUE when the response is an incomplete piece of a streamed (pipelined) response and more pieces are still to
     * come; FALSE when the response is complete (the stream has ended).
     *
     * @see \Swoole\Coroutine\Http2\Client::read()
     */
    public bool $pipeline = false;

    /**
     * Response headers, as an array of header names (lowercase) mapping to values. NULL when no response headers have
     * been received for this response object (e.g., on an individual piece of a streamed response that carries body
     * data only).
     */
    public ?array $headers = null;

    /**
     * Raw values of the "set-cookie" response headers, in the order they were received. It's an empty array when the
     * response has headers but no "set-cookie" ones, and NULL when no response headers have been received for this
     * response object at all.
     */
    public ?array $set_cookie_headers = null;

    /**
     * Cookies parsed out of the "set-cookie" response headers, as an array of cookie names mapping to (URL-decoded)
     * values. It's an empty array when the response has headers but no "set-cookie" ones, and NULL when no response
     * headers have been received for this response object at all.
     */
    public ?array $cookies = null;

    /**
     * Trailer fields of the response: header fields the server sent after the response body, in a trailing HEADERS
     * frame (e.g., the "grpc-status" field of a gRPC response), as an array of field names (lowercase) mapping to
     * values. NULL when the response carries no trailer fields.
     *
     * Trailer fields are also added to property $headers, as before Swoole 6.3.0; this property lists them on their
     * own.
     *
     * @see \Swoole\Http2\Response::$headers
     * @since 6.3.0
     */
    public ?array $trailers = null;

    /**
     * Response body. NULL when the response carries no body data (e.g., an individual piece of a streamed response
     * that only carries headers or trailers).
     *
     * When the server sends the body gzip-compressed (with a "content-encoding" response header starting with "gzip"),
     * it's decompressed automatically, as long as Swoole was built with zlib (which the build detects on its own).
     * Since Swoole 6.3.1, a body made of several gzip members one after another is decompressed completely, and a
     * body that is corrupt or ends before its gzip data is complete makes method
     * \Swoole\Coroutine\Http2\Client::recv() close the connection and return FALSE, with property $errCode of the
     * client set to SWOOLE_ERROR_HTTP_INVALID_PROTOCOL.
     */
    public ?string $data = null;
}
