<?php

declare(strict_types=1);

namespace Swoole\Async;

/**
 * Asynchronous (event-driven) TCP/UDP/Unix-socket client.
 *
 * This class provides a callback-style network client: instead of blocking, methods like connect() register the
 * operation with the event loop and return immediately, and results are delivered later through the event callbacks
 * registered with method on() (e.g., "connect", "receive", "close", "error"). It's the asynchronous counterpart of
 * the synchronous client \Swoole\Client, which it extends. In coroutine-style code, prefer
 * \Swoole\Coroutine\Client instead.
 *
 * Before Swoole 6.0.0, this class was provided by the separate ext-async extension; it has been part of Swoole
 * itself since 6.0.0.
 *
 * In native Windows builds of Swoole (supported since 6.3.0), this class is available since Swoole 6.3.2; Swoole 6.3.0
 * and 6.3.1 didn't register it there.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @since 6.0.0
 * @see \Swoole\Client
 * @see \Swoole\Coroutine\Client
 * @see \Swoole\Async\Client::on()
 */
class Client extends \Swoole\Client
{
    /**
     * Callback for the "connect" event, fired when the connection to the server has been established.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onConnect;

    /**
     * Callback for the "error" event, fired when the connection attempt fails.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onError;

    /**
     * Callback for the "receive" event, fired when data is received from the server.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onReceive;

    /**
     * Callback for the "close" event, fired when the connection is closed.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onClose;

    /**
     * Callback for the "bufferFull" event, fired when the send buffer is full.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onBufferFull;

    /**
     * Callback for the "bufferEmpty" event, fired when the send buffer has been drained.
     * NULL until registered through method on().
     *
     * @var callable|null
     * @see \Swoole\Async\Client::on()
     */
    private $onBufferEmpty;

    /**
     * Callback fired when the SSL handshake has completed successfully.
     * Unlike the other callbacks, it's registered through the $onSslReady parameter of method enableSSL(), not
     * through method on(). NULL until enableSSL() is called.
     *
     * @var callable|null
     * @see \Swoole\Async\Client::enableSSL()
     */
    private $onSSLReady;

    /**
     * Create a new asynchronous client object of the given socket type.
     *
     * The constructor only stores the socket type (and makes sure the process has an event loop to register the
     * client with later); the actual socket is not created until method connect() is called. Unlike the parent
     * class's constructor, it takes neither an $async nor an $id parameter.
     *
     * @param int $type Socket type. Please check comments on property \Swoole\Client::$type for more details.
     * @see \Swoole\Async\Client::connect()
     */
    public function __construct(int $type)
    {
    }

    /**
     * The destructor.
     *
     * There is no need to call this method directly. If the connection is still open when the object is destroyed, it
     * is closed automatically.
     */
    public function __destruct()
    {
    }

    /**
     * Start connecting to a remote server.
     *
     * Unlike the synchronous parent method \Swoole\Client::connect(), this call does not block: it registers the
     * connection attempt with the event loop and returns immediately. The result is delivered later through the
     * "connect" or "error" callbacks registered via Async\Client::on().
     *
     * Before the attempt is even started, the method fails (with a warning, or a fatal error for the missing-callback
     * cases) when the host is empty, when the port is out of range for a TCP client, when the client is already
     * connected, when the "receive" callback is missing, or when a stream (TCP/Unix stream) client is missing any of
     * the "connect", "error", or "close" callbacks. Those callbacks are optional for UDP clients.
     *
     * Since Swoole 6.3.0, an invalid setting passed to method set() (e.g., an SSL certificate file that doesn't exist,
     * an empty "package_eof", or a "bind_address" the client can't bind to) makes this method throw a
     * \Swoole\Exception before the attempt is started; before 6.3.0, it raised a fatal error (E_ERROR) or a warning
     * instead, as described in method \Swoole\Client::set().
     *
     * {@inheritDoc}
     * @param string $host Server host name or IP address (or socket path for Unix domain sockets). Host names are
     *                     resolved asynchronously.
     * @param int $port Server port. Not needed for Unix domain sockets.
     *                  For a TCP client, a port outside the range 1 to 65535 makes this method emit a warning
     *                  ("The port is invalid") and return FALSE.
     * @param float $timeout Connection timeout in seconds. Default: 0.5 seconds.
     * @param int $sock_flag Extra connection flag, passed through unchanged to the underlying client; see the parent
     *                       method \Swoole\Client::connect() for its meaning.
     * @return bool TRUE if the connection attempt was started (the outcome is reported later through the callbacks);
     *              FALSE if it couldn't be started at all (see above), or if the underlying connect call failed
     *              immediately (e.g., DNS resolution failed), in which case property $errCode is updated accordingly.
     * @throws \Swoole\Exception When a setting passed to method set() is invalid (since Swoole 6.3.0).
     * @see \Swoole\Async\Client::on()
     * @see \Swoole\Client::$errCode
     * @see \Swoole\Client::set()
     */
    public function connect(string $host, int $port = 0, float $timeout = 0.5, int $sock_flag = 0): bool
    {
    }

    /**
     * Temporarily stop receiving data from the connection.
     *
     * The connection is taken out of the event loop's read watch list, so the "receive" callback stops firing until
     * method wakeup() is called. This can be used to apply backpressure when data comes in faster than it can be
     * processed.
     *
     * @return bool TRUE if succeeds; otherwise FALSE (e.g., when the client is not connected, or receiving is
     *              already stopped).
     * @alias This method has an alias of \Swoole\Async\Client::pause().
     * @see \Swoole\Async\Client::pause()
     * @see \Swoole\Async\Client::wakeup()
     */
    public function sleep(): bool
    {
    }

    /**
     * Resume receiving data from the connection, undoing an earlier sleep() call.
     *
     * @return bool TRUE if succeeds; otherwise FALSE (e.g., when the client is not connected, or receiving is not
     *              stopped).
     * @alias This method has an alias of \Swoole\Async\Client::resume().
     * @see \Swoole\Async\Client::resume()
     * @see \Swoole\Async\Client::sleep()
     */
    public function wakeup(): bool
    {
    }

    /**
     * Stop receiving data from the server, without closing the connection.
     *
     * @return bool TRUE if succeeds; otherwise FALSE (e.g., when the client isn't connected, or receiving has been
     *              stopped already).
     * @alias This method is an alias of method \Swoole\Async\Client::sleep().
     * @see \Swoole\Async\Client::sleep()
     */
    public function pause(): bool
    {
    }

    /**
     * Start receiving data from the server again, after it was stopped.
     *
     * @return bool TRUE if succeeds; otherwise FALSE (e.g., when the client isn't connected, or receiving hasn't been
     *              stopped).
     * @alias This method is an alias of method \Swoole\Async\Client::wakeup().
     * @see \Swoole\Async\Client::wakeup()
     */
    public function resume(): bool
    {
    }

    /**
     * Enable SSL encryption on the connection.
     *
     * Before Swoole 6.2.0, this method was available only when Swoole was installed with configuration option
     * "--enable-openssl" included; since Swoole 6.2.0, OpenSSL support is always built in, so this method is always
     * available.
     *
     * Since Swoole 6.3.0, an invalid SSL setting passed to method set() (e.g., an "ssl_cert_file" that doesn't exist,
     * or an "ssl_key_file" given without an "ssl_cert_file") makes this method throw a \Swoole\Exception; before
     * 6.3.0, it raised a fatal error (E_ERROR) instead.
     *
     * {@inheritDoc}
     * @param callable|null $onSslReady Callback function to be executed when the SSL handshake is successful. Although
     *                                  the parameter is nullable for signature compatibility with the parent class, it
     *                                  is effectively required here: a \Swoole\Exception is thrown if it's left out,
     *                                  and passing NULL explicitly makes the method fail with a warning raised and
     *                                  FALSE returned.
     * @return bool TRUE if the SSL handshake is started successfully; otherwise FALSE.
     * @throws \Swoole\Exception When an SSL setting passed to method set() is invalid (since Swoole 6.3.0).
     */
    public function enableSSL(?callable $onSslReady = null): bool
    {
    }

    /**
     * Check if the client is connected or not.
     *
     * {@inheritDoc}
     *
     * @return bool TRUE if the client is connected; otherwise FALSE.
     */
    public function isConnected(): bool
    {
    }

    /**
     * Close the connection, causing the "close" event callback registered via method on() to fire.
     *
     * When the connection is still being established (method connect() was called, but the "connect" event hasn't
     * fired yet), this method cancels the attempt instead: no "connect", "error", or "close" event callback fires
     * afterward, and TRUE is returned. Since Swoole 6.3.2, the client also releases what it held for that attempt
     * right away, and property $sock is set to -1; before 6.3.2, none of it was ever released, so the client object
     * itself was never destroyed either.
     *
     * Unlike in the parent class, the $force parameter has no effect here: it's accepted only for signature
     * compatibility, and the connection is always actually closed (asynchronous clients don't support persistent
     * connections).
     *
     * {@inheritDoc}
     *
     * @param bool $force Ignored by this class.
     * @return bool TRUE if succeeds; otherwise FALSE (e.g., when the client is not connected).
     * @see \Swoole\Async\Client::on()
     */
    public function close(bool $force = false): bool
    {
    }

    /**
     * Register a callback for one of the client's events.
     *
     * Note: the Swoole extension names the first parameter $host (even though it holds an event name), so that's the
     * name to use when passing it as a named argument, e.g., $client->on(host: 'connect', callback: $fn). This stub
     * used to name it $event_name, as "on(string $event_name, callable $callback): bool"; it now declares
     * "on(string $host, callable $callback): bool", matching what the Swoole extension itself declares.
     *
     * @param string $host Name of the event to listen for. It must be one of the following (case-insensitive):
     *                     - "connect"     Fired when the connection to the server has been established.
     *                     - "receive"     Fired when data is received from the server.
     *                     - "close"       Fired when the connection is closed.
     *                     - "error"       Fired when the connection attempt fails.
     *                     - "bufferFull"  Fired when the send buffer is full.
     *                     - "bufferEmpty" Fired when the send buffer has been drained.
     *                     Any other name triggers a warning and makes the method return FALSE. Note that a
     *                     name is matched against the leading part of each event name above, in the order
     *                     listed, so a shortened name is accepted too (e.g., "conn" registers the "connect"
     *                     callback, and an empty string does as well).
     * @param callable $callback The callback to run when the event fires.
     * @return bool TRUE if the callback was registered; FALSE for an unknown event name. NULL comes back instead
     *              (with a warning raised) when $callback isn't actually callable.
     */
    public function on(string $host, callable $callback): bool
    {
    }
}
