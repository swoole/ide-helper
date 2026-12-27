<?php

declare(strict_types=1);

namespace Swoole\Coroutine\Http2;

use Swoole\Coroutine\Socket;
use Swoole\Http2\Request;
use Swoole\Http2\Response;

/**
 * Coroutine-friendly HTTP/2 client.
 *
 * This class provides an HTTP/2 client to be used inside coroutines. Requests are described with
 * \Swoole\Http2\Request objects and sent with method send(); responses come back as \Swoole\Http2\Response objects
 * from methods recv() and read(). Multiple requests can be multiplexed concurrently over a single connection, each
 * on its own HTTP/2 stream, and streamed (pipelined) request/response bodies are supported as well.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @alias This class has an alias of "\Co\Http2\Client" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Co\Http2\Client
 * @see \Swoole\Http2\Request
 * @see \Swoole\Http2\Response
 */
class Client
{
    /**
     * Error code of the last failed operation.
     *
     * The value is a C error number (errno) or a Swoole error code; it can be turned into a human-readable message
     * with function swoole_strerror().
     *
     * @see \swoole_strerror()
     */
    public int $errCode = 0;

    /**
     * Human-readable error message of the last failed operation.
     */
    public string $errMsg = '';

    /**
     * Unused. The property is declared for backward compatibility but is never updated by Swoole; since Swoole 4.2.10,
     * it always stays -1. Use property $socket to access the underlying connection instead.
     *
     * @see \Swoole\Coroutine\Http2\Client::$socket
     */
    public int $sock = -1;

    /**
     * Unused. The property is declared for backward compatibility but, since Swoole 4.4.0, is never updated by
     * Swoole; it always stays 0.
     */
    public int $type = 0;

    /**
     * Client settings set through method set(). NULL until set() is called for the first time.
     *
     * @see \Swoole\Coroutine\Http2\Client::set()
     */
    public ?array $setting = null;

    /**
     * The underlying socket object of the client. It stays NULL until method connect() succeeds, and goes back to
     * NULL once the connection is closed.
     *
     * @since 5.0.2
     */
    public ?Socket $socket = null;

    /**
     * TRUE while the client is connected to the server (set by a successful connect() call and cleared when the
     * connection is closed); otherwise FALSE.
     */
    public bool $connected = false;

    /**
     * Host name or IP address of the server to connect to, as passed to the constructor. NULL until the constructor
     * runs.
     */
    public ?string $host = null;

    /**
     * Port of the server to connect to, as passed to the constructor. Since Swoole 6.3.0, when 0 is passed, this
     * property holds the default port actually used instead: 443 when the connection is made over TLS/SSL, or 80
     * otherwise. Before 6.3.0, it held 0 in that case.
     */
    public int $port = 0;

    /**
     * Whether the connection to the server is made over TLS/SSL, as requested through the constructor's $open_ssl
     * parameter.
     *
     * @since 4.4.0
     */
    public bool $ssl = false;

    /**
     * ID of the last stream the server processed (or was still going to process) before shutting the connection down,
     * as reported in the GOAWAY frame received from the server.
     *
     * This property is only set when a GOAWAY frame is received from the server.
     *
     * @since 5.1.8 This property was accessible as a dynamic property in versions prior to Swoole 5.1.8, and it has been explicitly declared since Swoole 5.1.8.
     */
    public int $serverLastStreamId = 0;

    /**
     * Create a new HTTP/2 client for the given server.
     *
     * The constructor only stores the connection details in properties $host, $port, and $ssl; the actual connection
     * is not established until method connect() is called.
     *
     * A \Swoole\Coroutine\Http2\Client\Exception is thrown when $host is an empty string, or (since Swoole 6.3.0) when
     * $port is below 0 or above 65535 for a host that isn't a Unix domain socket (0 is accepted and means the default
     * port, i.e., 443 with TLS/SSL, or 80 without). Since Swoole 6.2.4, calling
     * the constructor a second time on the same object throws an \Error, since that would replace the connection the
     * object already manages.
     *
     * @param string $host The target host to connect to.
     * @param int $port The target port to connect to. Defaults to 80.
     * @param bool $open_ssl Whether to establish the connection over TLS/SSL. Before Swoole 6.2.0, setting this to
     *                       TRUE was supported only when Swoole was installed with the configuration option
     *                       "--enable-openssl" included, and the constructor threw a
     *                       \Swoole\Coroutine\Http2\Client\Exception otherwise; since Swoole 6.2.0, OpenSSL support
     *                       is always built in, so this option is always supported.
     * @throws Client\Exception When $host is empty, or (since Swoole 6.3.0) $port is out of range.
     * @throws \Error When the constructor is called more than once on the same object (since Swoole 6.2.4).
     */
    public function __construct(string $host, int $port = 80, bool $open_ssl = false)
    {
    }

    /**
     * Destructor of the client.
     *
     * There is no need to call this method directly. The underlying connection is closed automatically when the client
     * object is destroyed.
     */
    public function __destruct()
    {
    }

    /**
     * Set options of the client, e.g., timeout settings or SSL options.
     *
     * The settings are merged into any settings passed to previous calls of this method, and can be changed both
     * before and after connecting.
     *
     * Since Swoole 6.3.0, an invalid setting (e.g., an SSL certificate file that doesn't exist once the client is
     * connected) makes this method throw a \Swoole\Exception, and the settings given aren't merged into property
     * $setting. Before 6.3.0, such a setting was reported with a warning at most, and the settings were merged anyway.
     *
     * Since Swoole 6.3.1, option "http2_max_buffered_response_bytes" limits how many bytes of responses the client
     * holds in memory while a request body is waiting for the server to accept more data (see method send()). It
     * defaults to 64 MiB, and a value that isn't positive makes this method throw a \Swoole\Exception.
     *
     * @param array $settings Client settings.
     * @return bool Always TRUE (since Swoole 6.3.0, an invalid setting throws instead, as described above).
     * @throws \Swoole\Exception When a setting is invalid (since Swoole 6.3.0).
     * @see \Swoole\Coroutine\Http2\Client::$setting
     */
    public function set(array $settings): bool
    {
    }

    /**
     * Connect to the server, using the host, port, and SSL flag passed to the constructor, and perform the HTTP/2
     * connection handshake (sending the connection preface and initial settings).
     *
     * @return bool TRUE if the connection is established; otherwise FALSE (e.g., when already connected, or when
     *              the underlying socket fails to connect), with properties $errCode and $errMsg updated
     *              accordingly.
     */
    public function connect(): bool
    {
    }

    /**
     * Get statistics of the HTTP/2 connection.
     *
     * @param string $key An optional field name. When given, only the value of that field is returned. Supported
     *                    field names are "current_stream_id", "last_stream_id", "local_settings",
     *                    "remote_settings", and "active_stream_num".
     * @return int|array The value of the requested field (an array for "local_settings" and "remote_settings", an
     *                   integer for the rest), or (when no field name is given) an array containing all the fields
     *                   listed above. Despite the return type declared, NULL is returned at run time when an
     *                   unsupported field name is given. The type declared here matches the one the extension itself
     *                   declares, i.e., the mismatch is in Swoole, not in this stub.
     */
    public function stats(string $key = ''): int|array
    {
    }

    /**
     * Check if the given HTTP/2 stream exists on the connection.
     *
     * @param int $stream_id ID of the stream to check, as returned by method send(). A value of 0 checks whether
     *                       the connection itself exists.
     * @return bool TRUE if the stream exists (i.e., a request was sent on it and its response hasn't completed
     *              yet); otherwise FALSE.
     * @see \Swoole\Coroutine\Http2\Client::send()
     */
    public function isStreamExist(int $stream_id): bool
    {
    }

    /**
     * Send an HTTP/2 request to the server on a new stream.
     *
     * This method returns as soon as the request has been written out; it doesn't wait for the response. Call
     * method recv() (or read()) to receive the response. Multiple requests can be sent before receiving any
     * response; each request gets its own stream ID.
     *
     * Since Swoole 6.3.1, the request body is sent only as fast as the server allows: HTTP/2 lets each side limit how
     * much body data it accepts before granting more (this is called flow control), and the client now waits, without
     * blocking other coroutines, until the server grants more room. Before 6.3.1, the client ignored that limit and
     * sent the whole body at once. While waiting, the client keeps receiving responses to other requests and holds
     * them for later calls to method recv(). When those held responses exceed option
     * "http2_max_buffered_response_bytes" (64 MiB by default; see method set()) or number more than 128, the
     * connection is closed, FALSE is returned, and property $errCode is set to SOCKET_ENOBUFS; complete responses
     * already held can still be received with method recv().
     *
     * @param Request $request The request to send.
     * @return int|false ID of the HTTP/2 stream created for the request (an odd number, increasing with every
     *                   request), or FALSE on failure, with properties $errCode and $errMsg updated accordingly, e.g.:
     *                   - The client is not connected.
     *                   - Since Swoole 6.3.1, as many streams are open as the server allows at the same time (see
     *                   SETTINGS_MAX_CONCURRENT_STREAMS in the HTTP/2 protocol). Property $errCode is set to
     *                   SWOOLE_ERROR_HTTP2_TOO_MANY_STREAMS in this case. Wait for a response with method recv()
     *                   before sending another request.
     *                   - Since Swoole 6.3.1, the server has sent a GOAWAY frame without an error, announcing that it
     *                   won't accept new requests on this connection (see method recv()). Since Swoole 6.3.2,
     *                   property $errCode is set to SWOOLE_ERROR_SESSION_CLOSING in this case; before 6.3.2, the
     *                   properties were left unchanged.
     * @throws Client\Exception Since Swoole 6.3.0, when a cookie of the request has a "name=value" pair longer than
     *                          4096 bytes, or when the compressed headers of the request are larger than the
     *                          biggest frame the server accepts (16384 bytes, unless the server advertises a larger
     *                          limit); the connection is closed in the latter case.
     * @see \Swoole\Coroutine\Http2\Client::recv()
     */
    public function send(Request $request): int|false
    {
    }

    /**
     * Write more body data to a stream created in streaming (pipeline) mode.
     *
     * The stream must have been created by sending a request with property $pipeline set to TRUE, and must not have
     * been ended yet.
     *
     * Since Swoole 6.2.5, a piece of data larger than the biggest frame the server accepts (16384 bytes, unless the
     * server advertises a larger limit in its SETTINGS frame) is split into several DATA frames; before 6.2.5, it was
     * sent as one oversized frame, which a server may reject as a protocol error.
     *
     * Since Swoole 6.3.1, the data is sent only as fast as the server allows, the same way as a request body sent
     * through method send() (see that method for details). If the server terminates the stream with an RST_STREAM
     * frame meanwhile, FALSE is returned with property $errCode set to SWOOLE_ERROR_HTTP2_STREAM_NOT_FOUND, and if
     * another coroutine is still writing to the same stream, FALSE is returned with property $errCode set to
     * SOCKET_EBUSY.
     *
     * @param int $stream_id ID of the stream to write to, as returned by method send().
     * @param mixed $data The data to write: either a string (sent as is) or an array of form fields (sent
     *                    URL-encoded).
     * @param bool $end_stream Whether to mark the request as finished after writing this piece of data.
     * @return bool TRUE if the data is written out; otherwise FALSE, with properties $errCode and $errMsg updated
     *              accordingly.
     * @see \Swoole\Http2\Request::$pipeline
     */
    public function write(int $stream_id, mixed $data, bool $end_stream = false): bool
    {
    }

    /**
     * Receive a response from the server.
     *
     * Frames that don't complete a response (SETTINGS, PING, WINDOW_UPDATE, PUSH_PROMISE, and frames belonging to a
     * stream that has already been closed) are handled internally and don't make this method return; the method keeps
     * waiting for the next frame instead.
     *
     * Since Swoole 6.3.1, when the server terminates a stream with an RST_STREAM frame before its response is complete,
     * a Response object is returned for that stream, with property $statusCode set to
     * SWOOLE_HTTP_CLIENT_ESTATUS_SERVER_RESET and property $errCode set to the HTTP/2 error code the server sent (one
     * of the SWOOLE_HTTP2_ERROR_* constants). Before 6.3.1, such a stream was discarded quietly and no response was
     * handed back for it.
     *
     * Since Swoole 6.3.1, a GOAWAY frame without an error (SWOOLE_HTTP2_ERROR_NO_ERROR) lets the requests the server
     * still processes finish first: a Response object like the one described above, with property $errCode set to
     * SWOOLE_HTTP2_ERROR_REFUSED_STREAM, is returned for each request the server won't process, new requests are
     * refused, and the connection is closed once the remaining responses are complete, or when the read timeout
     * (60 seconds at most) runs out first. Before 6.3.1, every GOAWAY frame closed the connection at once. Since Swoole
     * 6.3.3, a single call of this method timing out during that wait no longer closes the connection.
     *
     * Since Swoole 6.3.2, a response that breaks the HTTP/2 rules for its own stream makes the client cancel only that
     * stream (by sending an RST_STREAM frame to the server) and return a Response object for it, like the one described
     * above, with property $errCode set to SWOOLE_HTTP2_ERROR_PROTOCOL_ERROR. That's the case when the response
     * headers are malformed or out of order (e.g., an invalid ":status" pseudo-header), or when the body doesn't match
     * the response: a body longer or shorter than its "Content-Length" header says, or any body at all for a response
     * that can't have one (to a HEAD request, or with status code 1xx, 204, or 304). The same happens when the server
     * sends a WINDOW_UPDATE frame for the stream with an increment of 0 (property $errCode is set to
     * SWOOLE_HTTP2_ERROR_PROTOCOL_ERROR) or with an increment that makes the stream's window exceed the maximum the
     * HTTP/2 protocol allows (SWOOLE_HTTP2_ERROR_FLOW_CONTROL_ERROR). Before 6.3.2, the body length wasn't checked, an
     * invalid ":status" pseudo-header closed the whole connection, and a stream with such a WINDOW_UPDATE frame was
     * canceled without a response being handed back for it.
     *
     * @param float $timeout The maximum time to wait for a response (in seconds).
     *                       - > 0: The timeout value in seconds.
     *                       - < 0: No timeout.
     *                       - 0 (the default): Use the read timeout configured on the underlying socket, which is 60
     *                       seconds unless changed through option "timeout" of method \Swoole\Coroutine\Http2\Client::set().
     * @return Response|false Returns a Response object, or FALSE in the following cases:
     *                        - The connection is not established yet, or has been closed already. Property $errCode is
     *                        set to SWOOLE_ERROR_CLIENT_NO_CONNECTION in this case.
     *                        - No complete frame is received within the given timeout, or reading from the socket fails
     *                        (e.g., because the server closed the connection).
     *                        - A GOAWAY frame is received (since Swoole 6.3.1, only a GOAWAY frame with an error, or
     *                        the end of the wait described above after one without an error). The connection gets
     *                        closed, and properties $errCode, $errMsg and $serverLastStreamId are updated based on the
     *                        content of the frame. Since Swoole 6.2.6,
     *                        a GOAWAY frame too short to be valid closes the connection too, with property $errCode set
     *                        to SWOOLE_HTTP2_ERROR_FRAME_SIZE_ERROR and $serverLastStreamId left unchanged.
     *                        - Since Swoole 6.2.7, a PING frame whose payload isn't exactly 8 bytes long, as the
     *                        HTTP/2 protocol requires. The connection gets closed, with property $errCode set to
     *                        SWOOLE_HTTP2_ERROR_FRAME_SIZE_ERROR.
     *                        - Since Swoole 6.3.0, a WINDOW_UPDATE or RST_STREAM frame whose payload isn't exactly 4
     *                        bytes long, as the HTTP/2 protocol requires. The connection gets closed, with property
     *                        $errCode set to SWOOLE_HTTP2_ERROR_FRAME_SIZE_ERROR.
     *                        - Since Swoole 6.3.0, a SETTINGS frame announcing a maximum frame size outside the range
     *                        the HTTP/2 protocol allows (16384 to 16777215 bytes). The connection gets closed, with
     *                        property $errCode set to SWOOLE_HTTP2_ERROR_PROTOCOL_ERROR.
     *                        - Since Swoole 6.3.0, a frame that breaks the framing rules of the HTTP/2 protocol, e.g.,
     *                        a HEADERS frame with invalid padding, a header block interrupted by another frame before
     *                        its CONTINUATION frames are complete, or a DATA frame carrying more data than the client
     *                        allowed for the stream. Since Swoole 6.3.1, more such violations are caught, e.g., a
     *                        GOAWAY frame sent on a stream other than stream 0, a DATA or HEADERS frame on a stream the
     *                        client never opened, a PUSH_PROMISE frame the client didn't allow, a header block that
     *                        can't be decoded, or more data than the client allowed for the whole connection; for many
     *                        of them, the client first sends the server a GOAWAY frame naming the error. The connection
     *                        gets closed, with property $errCode set to the matching SWOOLE_HTTP2_ERROR_* code (e.g.,
     *                        SWOOLE_HTTP2_ERROR_PROTOCOL_ERROR, SWOOLE_HTTP2_ERROR_FRAME_SIZE_ERROR,
     *                        SWOOLE_HTTP2_ERROR_FLOW_CONTROL_ERROR, or SWOOLE_HTTP2_ERROR_COMPRESSION_ERROR).
     *                        - A received frame can't be handled, e.g., when sending back a SETTINGS/PING
     *                        acknowledgement or a WINDOW_UPDATE frame fails, or when the payload of a gzip-compressed
     *                        DATA frame can't be decompressed.
     *                        Properties $errCode and $errMsg are updated in all the cases above.
     * @see \Swoole\Coroutine\Http2\Client::read()
     */
    public function recv(float $timeout = 0): Response|false
    {
    }

    /**
     * Read a response from the server in pipeline mode.
     *
     * This method behaves the same as method \Swoole\Coroutine\Http2\Client::recv(), except that it returns a Response
     * object as soon as a piece of a pipelined (streamed) response is available, instead of waiting for the whole
     * response to end. Property $pipeline of the returned Response object tells if more pieces are still to come.
     *
     * @param float $timeout The maximum time to wait for a response (in seconds). Please check method
     *                       \Swoole\Coroutine\Http2\Client::recv() for what the values mean.
     * @return Response|false Returns a Response object, or FALSE on failure. Please check method
     *                        \Swoole\Coroutine\Http2\Client::recv() for the exact failure cases.
     * @see \Swoole\Coroutine\Http2\Client::recv()
     * @since 4.5.0
     */
    public function read(float $timeout = 0): Response|false
    {
    }

    /**
     * Send a GOAWAY frame to the remote peer.
     *
     * @param int $error_code An HTTP2 error code that contains the reason for closing the connection. HTTP2 error codes are defined as SWOOLE_HTTP2_ERROR_* constants.
     * @param string $debug_data Additional debug data to send to the remote peer.
     * @return bool TRUE on success; FALSE when the client isn't connected, when sending the frame fails, or (since
     *              Swoole 6.3.0) when $debug_data doesn't fit in a single frame the server accepts (i.e., it's longer
     *              than 16376 bytes, unless the server advertises a larger frame size), in which case a warning is
     *              raised and nothing is sent.
     * @see \Swoole\Http\Response::goaway()
     */
    public function goaway(int $error_code = SWOOLE_HTTP2_ERROR_NO_ERROR, string $debug_data = ''): bool
    {
    }

    /**
     * Send a PING frame to the server, to check the connection or keep it alive.
     *
     * This method only sends the frame; the server's PING acknowledgement is handled internally by recv()/read().
     *
     * @return bool TRUE if the PING frame is sent; otherwise FALSE (e.g., when the client is not connected), with
     *              properties $errCode and $errMsg updated accordingly.
     */
    public function ping(): bool
    {
    }

    /**
     * Close the connection to the server.
     *
     * Any streams still active on the connection are discarded.
     *
     * @return bool TRUE if the connection was open and is now closed; otherwise FALSE (e.g., when there was no open
     *              connection, or when the underlying socket fails to close), with properties $errCode and $errMsg
     *              updated accordingly.
     */
    public function close(): bool
    {
    }
}
