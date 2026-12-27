<?php

declare(strict_types=1);

namespace Swoole\Http;

/**
 * An HTTP request received by a Swoole HTTP server.
 *
 * Objects of this class are created by Swoole and passed to the "Request" event callback of a \Swoole\Http\Server
 * (or \Swoole\WebSocket\Server), or to a handler registered through method \Swoole\Coroutine\Http\Server::handle(),
 * together with a \Swoole\Http\Response object used to reply. The parsed request is exposed through public
 * properties that play the roles of PHP's superglobals (e.g., property $get for $_GET, $post for $_POST, $files for
 * $_FILES, and $server for $_SERVER); the raw request body is available through method getContent().
 *
 * A Request object can also be created on its own through method Request::create() and fed raw HTTP data through
 * method Request::parse(), e.g., to parse HTTP requests received over a plain socket.
 *
 * @see \Swoole\Http\Response
 * @see \Swoole\Http\Server
 * @not-serializable Objects of this class cannot be serialized.
 */
class Request
{
    /**
     * File descriptor (session ID) of the connection the request comes from.
     */
    public int $fd = 0;

    /**
     * Stream ID of the request when the HTTP/2 protocol is used; it stays 0 for HTTP/1.x requests.
     */
    public int $streamId = 0;

    /**
     * The HTTP headers of the request, with all header names in lowercase (e.g., $request->header['user-agent']).
     *
     * It's NULL until the request headers have been parsed. Trailer fields at the end of a chunked request body are
     * not included: since Swoole 6.2.5, they are skipped while parsing the body; before 6.2.5, they were mixed in with
     * the regular headers.
     *
     * When a header is sent more than once, only its last value is kept for the common headers "host", "user-agent",
     * "accept", "content-type", "content-length", "authorization", "connection", and "accept-encoding"; any other
     * repeated header becomes an array of all its values, in the order received, e.g.,
     * ```php
     * $request->header['x-metadata']; // ['first', 'second']
     * ```
     * Since Swoole 6.3.2, HTTP/2 requests follow the same rule; before 6.3.2, only the last value of any repeated
     * header was kept for them. Over HTTP/2, repeated "cookie" headers are joined into one string with "; " instead,
     * and the ":authority" pseudo-header is exposed as "host". Since Swoole 6.3.2, ":authority" takes precedence over a
     * "host" header sent in the same HTTP/2 request; before 6.3.2, whichever of the two came last was kept.
     */
    public ?array $header = null;

    /**
     * The trailer fields of the request: header fields sent by the client after the request body, as an array of field
     * names (lowercase) mapping to values (a field sent more than once maps to an array of its values).
     *
     * Only requests received over HTTP/2 can fill this property, when the client ends the request with a trailing
     * HEADERS frame (e.g., gRPC clients do). It's NULL otherwise. Trailer fields at the end of an HTTP/1.1 chunked
     * request body are skipped, not stored here (see property $header).
     *
     * @see \Swoole\Http\Request::$header
     * @since 6.3.0
     */
    public ?array $trailer = null;

    /**
     * Information about the request and the connection, with all keys in lowercase, e.g., "request_method",
     * "request_uri", "path_info", "query_string", "request_time", "server_protocol", "remote_addr", and "remote_port".
     * It's similar to the superglobal $_SERVER in PHP.
     *
     * Since Swoole 6.2.0, when the request is handled by a Swoole HTTP server, the array also contains a
     * "server_addr" entry: the IP address of the server side of the connection (i.e., the local address the client
     * connected to).
     *
     * It's NULL until the request has been parsed.
     */
    public ?array $server = null;

    /**
     * The cookies parsed from the request.
     *
     * It's NULL when the request carries no cookies, or if option 'parse_cookie' is set to FALSE when creating the
     * Request object. e.g.,
     * ```php
     * $request = Request::create(['parse_cookie' => false]);
     * $request->parse($data);
     * var_dump($request->cookie); // NULL
     * ```
     */
    public ?array $cookie = null;

    /**
     * The query string parameters of the request, like the superglobal $_GET in PHP.
     *
     * It's NULL when the request has no query string.
     */
    public ?array $get = null;

    /**
     * The files uploaded with the request (via multipart/form-data), like the superglobal $_FILES in PHP.
     *
     * It's NULL when the request contains no uploaded file. Option 'parse_files' of method Request::create() doesn't
     * stop this property from being populated; it only controls whether files uploaded under array-style field names
     * (e.g., "files[]") get restructured into nested arrays the way the superglobal $_FILES does.
     *
     * Since Swoole 6.2.4, when Swoole fails to create the temporary file for an uploaded file (e.g., because the
     * upload temporary directory doesn't exist or isn't writable), field "error" of that file's entry is set to
     * UPLOAD_ERR_NO_TMP_DIR (6); before 6.2.4, the entry looked like a successful upload (error 0) with no file
     * behind it.
     *
     * Since Swoole 6.2.5, field "tmp_name" of an entry always names a temporary file Swoole itself created for the
     * upload; before 6.2.5, a specially crafted multipart request could make a path of the client's choosing appear
     * there (and get deleted along with the request).
     *
     * Since Swoole 6.3.3, a multipart body whose boundary (the separator named in header "Content-Type") is longer than
     * 70 characters is rejected, as is one that gives a form field name or file name in array syntax (e.g., name[]="a"
     * instead of name="a[]"). A form field name or file name containing an encoded NUL byte ("%00") is cut off right
     * before it.
     *
     * @see \Swoole\Http\Request::create()
     * @see \Swoole\Http\Request::$tmpfiles
     */
    public ?array $files = null;

    /**
     * The form data submitted in the request body, like the superglobal $_POST in PHP.
     *
     * It's NULL when the request body contains no form data. Option 'parse_body' of method Request::create() applies
     * to urlencoded bodies (Content-Type "application/x-www-form-urlencoded") only: with the option set to FALSE, such
     * bodies aren't parsed into this property. Form fields submitted as "multipart/form-data" end up in this property
     * either way.
     *
     * @see \Swoole\Http\Request::create()
     */
    public ?array $post = null;

    /**
     * Paths of the temporary files that store the uploaded files of the request.
     *
     * The temporary files are deleted automatically once the request is destroyed. It's NULL when the request contains
     * no uploaded file.
     *
     * The files deleted are the ones listed in this property at the moment the request object is destroyed (Swoole
     * re-reads the property at that point since Swoole 6.2.5), so removing an entry from the array, or assigning a new
     * array, keeps the files that are no longer listed. Since Swoole 6.2.5, the paths listed here always name
     * temporary files Swoole itself created; before 6.2.5, a specially crafted multipart request could get a path of
     * the client's choosing listed here, and thus deleted.
     *
     * @see \Swoole\Http\Request::$files
     */
    public ?array $tmpfiles = null;

    /**
     * Get the request content, kind of like function call fopen('php://input').
     *
     * @return string|false Return the body of the request, or an empty string when the request has no body; return
     *                      FALSE when error happens.
     * @alias This method has an alias of \Swoole\Http\Request::rawContent().
     * @see \Swoole\Http\Request::rawContent()
     * @since 4.5.0
     */
    public function getContent(): string|false
    {
    }

    /**
     * Get the request content, kind of like function call fopen('php://input').
     *
     * @return string|false Return the body of the request, or an empty string when the request has no body; return
     *                      FALSE when error happens.
     * @alias Alias of method \Swoole\Http\Request::getContent().
     * @see \Swoole\Http\Request::getContent()
     */
    public function rawContent(): string|false
    {
    }

    /**
     * Get the whole raw HTTP request as received on the wire, i.e., the request line and headers followed by the body.
     *
     * This differs from getContent()/rawContent(), which return the request body only. It works for HTTP/1.x requests
     * only; on an HTTP/2 request it fails with a warning and returns FALSE, because HTTP/2 has no equivalent single raw
     * byte stream.
     *
     * @return string|false Return the raw request data; return an empty string when no data is available; return FALSE
     *                      on error, or when called on an HTTP/2 request.
     * @see \Swoole\Http\Request::getContent()
     * @see \Swoole\Http\Request::rawContent()
     */
    public function getData(): string|false
    {
    }

    /**
     * Create an HTTP request object.
     *
     * @param array $options The options for the Request object. Only the following options are supported:
     *                       - 'parse_cookie' (boolean; default is TRUE): To parse the cookies or not.
     *                       - 'parse_body' (boolean; default is TRUE): To parse urlencoded form data in the request body (Content-Type "application/x-www-form-urlencoded") into property $post or not. Form fields submitted as "multipart/form-data" are parsed regardless of this option.
     *                       - 'parse_files' (boolean; default is TRUE): To restructure files uploaded under array-style field names (e.g., "files[]") into nested arrays in property $files (the way the superglobal $_FILES does) or not. Uploaded files are processed and listed in property $files either way.
     *                       - 'upload_tmp_dir' (string): The temporary directory to store the uploaded files. Since Swoole 6.3.0, it defaults to PHP's own temporary directory (the one returned by function sys_get_temp_dir()); before 6.3.0, it defaulted to "/tmp".
     *                       - 'enable_compression' (boolean; default is TRUE if Swoole is installed with zlib/Brotli/zstd, otherwise FALSE): To enable HTTP compression or not.
     *                       - 'compression_level' (integer): Compression level. 1-9 are supported. The higher the level, the better the compression, but the more CPU it will consume. The default is 1. Like option 'enable_compression', this option is recognized only when Swoole is installed with zlib/Brotli/zstd.
     *                       - 'websocket_compression' (boolean; default is FALSE): To allow compressing data transferred over the WebSocket connection (once the request completes a WebSocket handshake) or not. This option exists only when Swoole is compiled with zlib support.
     * @return Request The HTTP request object created. Feed it raw request data using method Request::parse().
     * @see \Swoole\Http\Request::parse()
     * @since 4.6.0
     */
    public static function create(array $options = []): Request
    {
    }

    /**
     * Parse the raw HTTP request data.
     *
     * This method can be called multiple times to feed the request data in pieces; use method Request::isCompleted()
     * to check if the whole request has been received. Since Swoole 6.2.4, a piece may end anywhere, even in the
     * middle of the request line or of a header. Before 6.2.4, a request path or header value cut across two pieces
     * was parsed wrongly (each part was taken as a complete value), so pieces had to end on line boundaries to be
     * parsed reliably.
     *
     * @param string $data The raw HTTP request data (or a piece of it) to parse.
     * @return int|false Return the number of bytes successfully parsed; when the data given is malformed, this can be
     *                   less than the length of the data. It's less as well when the data goes on past the end of the
     *                   request (e.g., with the start of the next request on the same connection): parsing stops at
     *                   the end of the request, and the remaining bytes are left for the caller to handle. Since
     *                   Swoole 6.3.1, those remaining bytes aren't kept in the Request object; before 6.3.1, they were,
     *                   so methods getContent() and getData() could return them as part of the request. Return FALSE when the whole request has been received
     *                   already, or when the method is called on a Request object that wasn't created by method
     *                   \Swoole\Http\Request::create().
     * @see \Swoole\Http\Request::isCompleted()
     * @since 4.6.0
     */
    public function parse(string $data): int|false
    {
    }

    /**
     * Check if the HTTP request has been fully received.
     *
     * @return bool Return TRUE if the whole request (headers and body) has been received; return FALSE otherwise.
     * @see \Swoole\Http\Request::parse()
     * @since 4.6.0
     */
    public function isCompleted(): bool
    {
    }

    /**
     * Get the HTTP request method (e.g., "GET", "POST").
     *
     * @return string|false Return the request method in uppercase; return FALSE when the request has already been
     *                      finished or is otherwise unavailable.
     */
    public function getMethod(): string|false
    {
    }
}
