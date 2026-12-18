<?php

declare(strict_types=1);

namespace Swoole\Coroutine\Http;

use Swoole\Coroutine\Socket;

/**
 * A coroutine-style HTTP server.
 *
 * Since Swoole 6.2.0, when Swoole is installed with the "--enable-uring-socket" configuration option (which in turn
 * requires the "--enable-iouring" or "--with-liburing-dir" option), the sockets of this server are driven by
 * io_uring, a Linux facility for asynchronous I/O that can reduce the number of system calls needed per request. This
 * changes nothing in how the server is used from PHP.
 *
 * Since Swoole 6.2.4, when an HTTP/1.1 request carries header "Expect: 100-continue", the server answers with an
 * interim "100 Continue" response as soon as the request headers are in, before waiting for the request body, as
 * clients sending that header expect; before 6.2.4, such clients had to wait for their own timeout before sending
 * the body.
 *
 * Requests are limited in size by protocol setting "package_max_length" of the server (2 MB unless changed through
 * method Server::set()): a request whose headers, or whose headers and body together, exceed that limit is answered
 * with a "413 Request Entity Too Large" response. Since Swoole 6.2.4, the limit applies to requests sent with a
 * chunked body (header "Transfer-Encoding: chunked") as well; before 6.2.4, such requests were read in full no matter
 * how large they were.
 *
 * Since Swoole 6.2.5, trailer fields at the end of a chunked request body are skipped and no longer added to property
 * \Swoole\Http\Request::$header; before 6.2.5, they were mixed in with the regular headers. Also since 6.2.5, a
 * multipart request that tries to use the header name Swoole reserves internally for marking a file already saved to
 * disk is rejected, so the paths in properties \Swoole\Http\Request::$files and \Swoole\Http\Request::$tmpfiles always
 * point at files Swoole created itself.
 *
 * Since Swoole 6.3.2, an HTTP/2 request whose body length doesn't match its "content-length" header, or that carries
 * conflicting "content-length" headers, is refused with its stream reset (error code PROTOCOL_ERROR) instead of being
 * passed to the request handler.
 *
 * Also since Swoole 6.3.2, the headers of an HTTP/2 request are checked against the rules of the HTTP/2 protocol before
 * the request is passed on, and a request breaking them is refused the same way. That's the case, e.g., when a
 * pseudo-header such as ":method", ":scheme", or ":path" is missing or repeated, when a pseudo-header follows an
 * ordinary header, when a header name holds uppercase letters, when a header value holds control characters or starts
 * or ends with a space or tab, or when a connection-specific header such as "connection" or "transfer-encoding" is
 * sent.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @alias This class has an alias of "\Co\Http\Server" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Co\Http\Server
 * @since 4.4.0
 */
final class Server
{
    /**
     * File descriptor of the listening socket of the server.
     *
     * It's -1 until the server is constructed successfully.
     */
    public int $fd = -1;

    /**
     * The host name or IP address the server is bound to, as passed to the constructor.
     */
    public ?string $host = null;

    /**
     * The port the server listens on.
     *
     * When port 0 (the default) is passed to the constructor, this property holds the actual port picked by the
     * operating system; it's -1 until the server is constructed successfully.
     */
    public int $port = -1;

    /**
     * Whether SSL/TLS encryption is enabled on the server.
     */
    public bool $ssl = false;

    /**
     * Settings of the server.
     *
     * It's NULL until method Server::set() is called, or until the server is constructed with SSL/TLS enabled (which
     * stores setting "open_ssl" here).
     *
     * @see \Swoole\Coroutine\Http\Server::set()
     */
    public ?array $settings = null;

    /**
     * Error code of the last error happening on the listening socket; 0 when there is no error. Since Swoole 6.2.3,
     * it is set to SOCKET_EINVAL as well when method Server::start() rejects the settings in property $settings.
     *
     * @see \Swoole\Coroutine\Http\Server::$errMsg
     */
    public int $errCode = 0;

    /**
     * Error message of the last error happening on the listening socket; an empty string when there is no error.
     *
     * @see \Swoole\Coroutine\Http\Server::$errCode
     */
    public string $errMsg = '';

    /**
     * Create a coroutine HTTP server, bind it to the given host and port, and start listening.
     *
     * Since Swoole 6.2.4, calling the constructor a second time on the same object throws an \Error, since that would
     * replace the listening socket the object already manages.
     *
     * @param string $host The host name or IP address to bind to. It must not be empty. To listen on a Unix socket,
     *                     use a path prefixed with "unix:" (e.g., "unix:///tmp/server.sock").
     * @param int $port The port to listen on. When 0 (the default) is given for a TCP server, a random port is picked
     *                  by the operating system; check property $port for the actual port used.
     * @param bool $ssl Whether to enable SSL/TLS encryption. Before Swoole 6.2.0, this option was available only
     *                  when Swoole was installed with configuration option "--enable-openssl" included; since Swoole
     *                  6.2.0, OpenSSL support is always built in, so this option is always available.
     * @param bool $reuse_port Whether to allow multiple server processes to listen on the same port (socket option
     *                         SO_REUSEPORT).
     * @throws \Swoole\Exception When the host is empty, or when the server fails to bind to or listen on the given
     *                           host and port. Before Swoole 6.2.0, it was also thrown when SSL/TLS was requested but
     *                           Swoole was installed without OpenSSL support.
     * @throws \Error When the constructor is called more than once on the same object (since Swoole 6.2.4).
     */
    public function __construct(string $host, int $port = 0, bool $ssl = false, bool $reuse_port = false)
    {
    }

    /**
     * Update server settings.
     *
     * The settings given are merged into property $settings; they take effect (and, since Swoole 6.2.3, are validated)
     * when method Server::start() is called. Since Swoole 6.3.0, an invalid setting makes that method throw a
     * \Swoole\Exception; before 6.3.0 (starting from 6.2.3), an invalid protocol setting made it fail with FALSE
     * returned instead.
     *
     * Since Swoole 6.3.0, setting "service_name" makes the server register itself under that name with a service
     * registry through a name resolver (e.g., \Swoole\NameResolver\Consul or \Swoole\NameResolver\Nacos) once it
     * starts, keep the registration alive with periodic heartbeats, and remove it when the server shuts down. Related
     * settings: "service_resolver" (the \Swoole\NameResolver object to use; when left out, the one resolver passed
     * through coroutine option "name_resolver" that accepts the name is used), "service_address" and "service_port"
     * (the address announced, defaulting to the host and port of the server; an explicit IP address is required when
     * listening on a wildcard address such as 0.0.0.0, or on a Unix socket), "service_options" (an array handed to the
     * resolver), and "service_heartbeat_interval" (in seconds; 5 by default). An invalid combination of these settings
     * makes method Server::start() throw an \InvalidArgumentException. This feature is implemented in the PHP library
     * bundled with Swoole, so it requires PHP configuration setting swoole.enable_library to be on (the default).
     *
     * @param array $settings Settings to update, e.g., "http_parse_cookie", "http_parse_post", "http_parse_files",
     *                        "http_compression", "upload_tmp_dir", and protocol options of the underlying socket.
     * @return bool Always TRUE since Swoole 6.3.0, even when an empty array is given; before 6.3.0, FALSE was returned
     *              (and nothing was changed) for an empty array.
     * @see \Swoole\Coroutine\Http\Server::$settings
     * @see \Swoole\Coroutine\Http\Server::start()
     */
    public function set(array $settings): bool
    {
    }

    /**
     * Register a callback function to handle the HTTP requests specified by the URL pattern.
     *
     * @param string $pattern The URL pattern to match, e.g., "/index". A request is dispatched to the handler whose
     *                        pattern is a case-insensitive prefix of the request path. Pattern "/" is special: it is
     *                        the fallback handler for requests matching no other pattern. Requests matching no pattern
     *                        at all are answered with a "404 Not Found" response. When multiple patterns (other than
     *                        "/") match the same request path, which handler wins is undefined, so avoid registering
     *                        overlapping patterns.
     * @param callable $callback The callback function to handle the HTTP requests. It is called with two parameters: a
     *                           \Swoole\Http\Request object and a \Swoole\Http\Response object.
     * @return bool Return true on success. Return false on failure.
     *              Before Swoole 6.0.0, it returns void.
     * @see \Swoole\Http\Request
     * @see \Swoole\Http\Response
     */
    public function handle(string $pattern, callable $callback): bool
    {
    }

    /**
     * Start the server, accepting incoming connections in a loop.
     *
     * The settings in property $settings are applied first. The call then blocks the current coroutine until the
     * server is stopped with method Server::shutdown(), or until an unrecoverable error happens while accepting
     * connections. Each incoming connection is handled in a new coroutine.
     *
     * Since Swoole 6.2.7, a request whose header block doesn't hold a complete request line and headers (e.g., one
     * that starts with an empty line, "\r\n\r\n") is answered with a "400 Bad Request" response instead of being
     * passed to a request handler.
     *
     * Since Swoole 6.3.0, an invalid setting in property $settings (e.g., an unknown "package_length_type", or an
     * "upload_tmp_dir" that can't be created) makes this method throw a \Swoole\Exception before the server starts;
     * for an invalid socket or protocol setting, properties $errCode and $errMsg are set to SOCKET_EINVAL and its
     * message as well. Before 6.3.0, an invalid protocol setting made the method return FALSE (with $errCode and
     * $errMsg set the same way) instead, while some other invalid settings raised a fatal error (E_ERROR); and before
     * Swoole 6.2.3, an invalid protocol setting was reported with a warning only, and the server started anyway.
     *
     * @return bool Returns TRUE once the server is stopped with method Server::shutdown(). Returns FALSE, with
     *              properties $errCode and $errMsg updated accordingly and a warning raised, when an unrecoverable
     *              error happens while accepting a connection (e.g., the SSL context of the listening socket can't be
     *              created because of a bad certificate or key file, which sets $errCode to
     *              SWOOLE_ERROR_SSL_CREATE_CONTEXT_FAILED). Before Swoole 6.2.3, the method returned TRUE in this case,
     *              as if the server had been shut down normally.
     * @throws \Swoole\Exception When a setting in property $settings is invalid (since Swoole 6.3.0).
     * @see \Swoole\Coroutine\Http\Server::shutdown()
     * @see \Swoole\Coroutine\Http\Server::$errCode
     * @see \Swoole\Coroutine\Http\Server::$errMsg
     */
    public function start(): bool
    {
    }

    /**
     * Stop the server, making method Server::start() return.
     *
     * @see \Swoole\Coroutine\Http\Server::start()
     */
    public function shutdown(): void
    {
    }

    /**
     * Handle an incoming connection: parse the HTTP requests received on it and dispatch them to the registered
     * handlers. This method is used internally by method Server::start(); it runs in a separate coroutine, one for
     * each connection.
     *
     * @param Socket $conn The socket object of the incoming connection. Added since Swoole 5.1.0.
     * @see \Swoole\Coroutine\Http\Server::start()
     */
    private function onAccept(Socket $conn): void
    {
    }

    /**
     * Internal helper that sends the HTTP/2 frames queued for a connection, run in a separate coroutine when the loop
     * receiving data from that connection has queued frames that nothing else would send. It's called by Swoole itself;
     * it isn't meant to be called from PHP code.
     *
     * @param Socket $conn The socket object of the connection.
     * @since 6.3.0
     */
    private function flushHttp2Queue(Socket $conn): void
    {
    }
}
