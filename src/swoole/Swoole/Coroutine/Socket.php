<?php

declare(strict_types=1);

namespace Swoole\Coroutine;

use Swoole\Client;

/**
 * A coroutine-friendly socket class used to represent a socket connection.
 *
 * When runtime hook flag SWOOLE_HOOK_SOCKETS is enabled, this class is used to represent a \Socket object (i.e., it's a
 * child class of built-in PHP class \Socket).
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @alias This class has an alias of "\Co\Socket" when directive "swoole.use_shortname" is not explicitly turned off.
 * @see \Co\Socket
 * @see \Socket
 */
class Socket
{
    /**
     * File descriptor number of the underlying socket, or -1 before the socket is created.
     *
     * @readonly
     */
    public int $fd = -1;

    /**
     * Protocol family of the socket, e.g., AF_INET, AF_INET6, or AF_UNIX.
     *
     * @readonly
     */
    public int $domain = 0;

    /**
     * Type of the socket, e.g., SOCK_STREAM or SOCK_DGRAM.
     *
     * @readonly
     */
    public int $type = 0;

    /**
     * Protocol used by the socket, e.g., IPPROTO_TCP or IPPROTO_UDP.
     *
     * @readonly
     */
    public int $protocol = 0;

    /**
     * Error code of the last failed operation on the socket; 0 when the last operation succeeded.
     *
     * In native Windows builds of Swoole (supported since 6.3.0), when PHP's sockets extension is loaded too, a few
     * errors are reported with the Windows error numbers that extension uses for its SOCKET_E* constants, so this
     * property can be compared with those constants: SOCKET_EINVAL, SOCKET_EBADF, SOCKET_ENOTCONN, SOCKET_ETIMEDOUT,
     * SOCKET_ECONNREFUSED (since Swoole 6.3.2), and SOCKET_ECONNRESET (since Swoole 6.3.3). Other errors keep Swoole's own
     * error numbers.
     *
     * @see \Swoole\Coroutine\Socket::$errMsg
     */
    public int $errCode = 0;

    /**
     * Error message of the last failed operation on the socket; an empty string when the last operation succeeded.
     *
     * @see \Swoole\Coroutine\Socket::$errCode
     */
    public string $errMsg = '';

    /**
     * Internal bookkeeping used when this object is exposed to PHP's own sockets extension; not meant to be read or
     * written by application code.
     *
     * This property exists only when Swoole is built with support for PHP's sockets extension (i.e., the sockets
     * extension is available and Swoole is compiled with the "--enable-sockets" configuration option, or with
     * "--enable-php-sockets" in a native Windows build, which Swoole supports since 6.3.0).
     *
     * @since 5.1.0
     */
    public bool $__ext_sockets_nonblock = false;

    /**
     * Internal bookkeeping used when this object is exposed to PHP's own sockets extension; not meant to be read or
     * written by application code.
     *
     * This property exists only when Swoole is built with support for PHP's sockets extension (i.e., the sockets
     * extension is available and Swoole is compiled with the "--enable-sockets" configuration option, or with
     * "--enable-php-sockets" in a native Windows build, which Swoole supports since 6.3.0).
     *
     * @since 5.1.0
     */
    public int $__ext_sockets_timeout = 0;

    /**
     * Create a new socket.
     *
     * The constructor can only be called once per object; calling it a second time throws an \Error.
     *
     * @param int $domain Protocol family of the socket, e.g., AF_INET, AF_INET6, or AF_UNIX.
     * @param int $type Type of the socket, e.g., SOCK_STREAM or SOCK_DGRAM.
     * @param int $protocol Protocol used by the socket, e.g., IPPROTO_TCP or IPPROTO_UDP. The default value IPPROTO_IP
     *                      (which equals 0) picks the default protocol of the given domain and type automatically.
     * @throws Socket\Exception When the underlying socket can not be created.
     * @throws \Error When the constructor is called more than once on the same object.
     */
    public function __construct(int $domain, int $type, int $protocol = IPPROTO_IP)
    {
    }

    /**
     * Bind the socket to a given address and port.
     *
     * @param string $address The IP address (or, for AF_UNIX sockets, the file path) to bind the socket to.
     * @param int $port The port to bind the socket to. If it's 0 (the default), the operating system picks a random
     *                  available port, which can be retrieved with method \Swoole\Coroutine\Socket::getsockname().
     * @return bool Returns TRUE on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::getsockname()
     */
    public function bind(string $address, int $port = 0): bool
    {
    }

    /**
     * Start listening for incoming connections on the socket.
     *
     * The socket should be bound to an address and port first through method \Swoole\Coroutine\Socket::bind().
     *
     * @param int $backlog The maximum number of pending connections queued by the operating system.
     * @return bool Returns TRUE on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::bind()
     * @see \Swoole\Coroutine\Socket::accept()
     */
    public function listen(int $backlog = 512): bool
    {
    }

    /**
     * Accept an incoming connection on a listening socket.
     *
     * The calling coroutine yields until a new connection arrives, without blocking the process.
     *
     * @param float $timeout The maximum time to wait for a connection (in seconds). If it's 0 (the default), the
     *                       socket's own receive timeout applies (60 seconds unless changed); a negative value means
     *                       waiting indefinitely.
     * @return Socket|false Returns a new \Swoole\Coroutine\Socket object representing the accepted connection on
     *                      success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::listen()
     */
    public function accept(float $timeout = 0): Socket|false
    {
    }

    /**
     * Connect the socket to a remote address.
     *
     * The calling coroutine yields until the connection is established, without blocking the process.
     *
     * @param string $host The IP address or host name to connect to; for AF_UNIX sockets, the file path of the Unix socket.
     * @param int $port The port to connect to. It's required for AF_INET and AF_INET6 sockets, and must be between 1 and 65535.
     * @param float $timeout The maximum time to wait for the connection to be established (in seconds). If it's 0 (the
     *                       default), the socket's own connect timeout applies (10 seconds unless changed); a negative
     *                       value means waiting indefinitely.
     * @return bool Returns TRUE on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     */
    public function connect(string $host, int $port = 0, float $timeout = 0): bool
    {
    }

    /**
     * Check liveness of the socket.
     *
     * @return bool Returns true if the socket is still alive, false otherwise.
     * @since 4.5.0
     */
    public function checkLiveness(): bool
    {
    }

    /**
     * Get the coroutine ID that the socket is bound to of the specified event type.
     *
     * @param int $event Type of the event that the socket is performing inside the coroutine. It can be one of the following values:
     *                   - SWOOLE_EVENT_READ
     *                   - SWOOLE_EVENT_WRITE
     *                   - SWOOLE_EVENT_READ | SWOOLE_EVENT_WRITE.
     * @return int Returns the coroutine ID that the socket is bound to of the specified event type. Returns 0 if no matching coroutine is found.
     * @since 5.0.2
     */
    public function getBoundCid(int $event): int
    {
    }

    /**
     * Peek at the data available on the socket, without removing it from the socket buffer.
     *
     * The same data can still be received afterwards with one of the recv*() methods. Use this method only when there
     * is a specific reason to inspect data ahead of receiving it.
     *
     * Since Swoole 6.3.0, this method works like method recv() when no data is available yet: the calling coroutine
     * yields until some data arrives or the timeout is exceeded, without blocking the process. To return immediately
     * instead, pass flag MSG_DONTWAIT in $flags. Before 6.3.0, this method always returned immediately without
     * waiting, failing when no data was available.
     *
     * The signature of this method changed in Swoole 6.3.0:
     *   - before: public function peek(int $length = 65536): string|false
     *   - now:    public function peek(int $length = 65536, float $timeout = 0, int $flags = 0): string|false
     *
     * @param int $length The maximum number of bytes to peek at.
     * @param float $timeout The maximum time to wait for data (in seconds), since Swoole 6.3.0. If it's 0 (the
     *                       default), the socket's own receive timeout applies (60 seconds unless changed); a negative
     *                       value means waiting indefinitely.
     * @param int $flags Flags passed to the underlying recv(2) system call along with MSG_PEEK, since Swoole 6.3.0,
     *                   e.g., MSG_DONTWAIT to return immediately when no data is available. Default is 0.
     * @return string|false Returns the data available (up to $length bytes; possibly an empty string when the peer has
     *                      closed the connection) on success; otherwise FALSE, with properties $errCode and $errMsg
     *                      updated accordingly.
     * @see \Swoole\Coroutine\Socket::recv()
     * @see https://man7.org/linux/man-pages/man2/recv.2.html
     * @since 4.5.0
     */
    public function peek(int $length = 65536, float $timeout = 0, int $flags = 0): string|false
    {
    }

    /**
     * Receive data from the socket.
     *
     * The calling coroutine yields until some data arrives, without blocking the process. This method returns as soon
     * as any data is available, which can be fewer than $length bytes; use method recvAll() to keep receiving until
     * exactly $length bytes are returned.
     *
     * @param int $length The maximum number of bytes to receive.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return string|false Returns the data received on success (an empty string when the peer has closed the
     *                      connection); otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::recvAll()
     * @see \Swoole\Coroutine\Socket::recvLine()
     * @see \Swoole\Coroutine\Socket::recvWithBuffer()
     */
    public function recv(int $length = 65536, float $timeout = 0): string|false
    {
    }

    /**
     * Receive data from the socket, waiting until the requested number of bytes has arrived.
     *
     * Unlike method recv(), this method keeps receiving until exactly $length bytes have been collected, the peer
     * closes the connection, or an error occurs.
     *
     * @param int $length The number of bytes to receive.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return string|false Returns the data received on success (fewer than $length bytes when the peer closes the
     *                      connection halfway; an empty string when the connection is closed before any data arrives);
     *                      otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::recv()
     * @see \Swoole\Coroutine\Socket::recvLine()
     * @see \Swoole\Coroutine\Socket::recvWithBuffer()
     */
    public function recvAll(int $length = 65536, float $timeout = 0): string|false
    {
    }

    /**
     * Receive a single line of data from the socket.
     *
     * This method stops receiving once a newline ("\n") or carriage-return ("\r") character is received, or once
     * $length bytes have been collected, whichever comes first. The line-ending character, if any, is included in the
     * returned string.
     *
     * @param int $length The maximum number of bytes to receive.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return string|false Returns the line received on success (an empty string when the peer has closed the
     *                      connection); otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::recv()
     * @see \Swoole\Coroutine\Socket::recvAll()
     * @see \Swoole\Coroutine\Socket::recvWithBuffer()
     */
    public function recvLine(int $length = 65536, float $timeout = 0): string|false
    {
    }

    /**
     * Receive data from the socket, using an internal read buffer to reduce the number of system calls.
     *
     * This method behaves like method recv(), except that data is first read into an internal buffer in larger chunks
     * and then handed out from there. It's useful when making many small reads (e.g., a few bytes at a time).
     *
     * @param int $length The maximum number of bytes to receive.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return string|false Returns the data received on success (an empty string when the peer has closed the
     *                      connection); otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::recv()
     * @see \Swoole\Coroutine\Socket::recvAll()
     * @see \Swoole\Coroutine\Socket::recvLine()
     */
    public function recvWithBuffer(int $length = 65536, float $timeout = 0): string|false
    {
    }

    /**
     * Receive a complete protocol packet from the socket.
     *
     * Packet boundaries are detected according to the protocol settings configured through method
     * \Swoole\Coroutine\Socket::setProtocol() (e.g., length-based or EOF-based packet framing).
     *
     * @param float $timeout The maximum time to wait for a complete packet (in seconds). If it's 0 (the default), the
     *                       socket's own receive timeout applies (60 seconds unless changed); a negative value means
     *                       waiting indefinitely.
     * @return string|false Returns a complete packet on success (an empty string when the peer has closed the
     *                      connection); otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     *                      Since Swoole 6.2.4, when the call times out while a length-prefixed packet has only partly
     *                      arrived, FALSE is returned with $errCode set to SOCKET_ETIMEDOUT and the part received so
     *                      far is kept, so the next call continues assembling the same packet; before 6.2.4, such a
     *                      timeout was reported as an empty string (as if the peer had closed the connection) and the
     *                      partial packet was thrown away.
     * @see \Swoole\Coroutine\Socket::setProtocol()
     * @since 4.4.0
     */
    public function recvPacket(float $timeout = 0): string|false
    {
    }

    /**
     * Send data through the socket.
     *
     * The calling coroutine yields until the data is handed over to the operating system, without blocking the
     * process. This method may send only part of the data; use method sendAll() to make sure the whole string is sent.
     *
     * @param string $data The data to send.
     * @param float $timeout The maximum time to wait (in seconds). If it's 0 (the default), the socket's own send
     *                       timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return int|false Returns the number of bytes sent (which can be fewer than the length of $data) on success;
     *                   otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::sendAll()
     */
    public function send(string $data, float $timeout = 0): int|false
    {
    }

    /**
     * Receive data from the socket into multiple strings at once.
     *
     * This is a "scatter read": a single receive operation fills a list of strings of the given sizes one after
     * another, backed by the C function readv(2). Like method recv(), it returns as soon as some data is available,
     * which can be less than the total requested size; use method readVectorAll() to keep receiving until all the
     * requested bytes have arrived.
     *
     * @param array $io_vector A list of positive integers, each being the number of bytes to read into the string at
     *                         the same position of the returned array. It can contain at most IOV_MAX (typically 1024)
     *                         elements. An exception of class \Swoole\Coroutine\Socket\Exception is thrown if any
     *                         element is not an integer or is not greater than 0 (before Swoole 6.3.0, only a
     *                         negative integer was rejected, and 0 was accepted), or (since Swoole 6.3.0) if the
     *                         sizes add up to more than the largest supported total length.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return array|false Returns a list of strings holding the data received on success (an empty array when the peer
     *                     has closed the connection); when fewer bytes arrive than requested, the returned array
     *                     contains fewer and/or shorter strings than requested. Otherwise, returns FALSE, with
     *                     properties $errCode and $errMsg updated accordingly.
     * @see https://man7.org/linux/man-pages/man2/readv.2.html The C function readv(2) behind this method.
     * @see \Swoole\Coroutine\Socket::readVectorAll()
     * @since 4.5.7
     */
    public function readVector(array $io_vector, float $timeout = 0): array|false
    {
    }

    /**
     * Receive data from the socket into multiple strings at once, waiting until all the requested bytes have arrived.
     *
     * This method works the same way as method readVector(), except that it keeps receiving until all the requested
     * bytes have been collected, the peer closes the connection, or an error occurs.
     *
     * @param array $io_vector A list of positive integers, each being the number of bytes to read into the string at
     *                         the same position of the returned array. It can contain at most IOV_MAX (typically 1024)
     *                         elements. An exception of class \Swoole\Coroutine\Socket\Exception is thrown if any
     *                         element is not an integer or is not greater than 0 (before Swoole 6.3.0, only a
     *                         negative integer was rejected, and 0 was accepted), or (since Swoole 6.3.0) if the
     *                         sizes add up to more than the largest supported total length.
     * @param float $timeout The maximum time to wait for data (in seconds). If it's 0 (the default), the socket's own
     *                       receive timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return array|false Returns a list of strings holding the data received on success (an empty array when the peer
     *                     has closed the connection). Otherwise, returns FALSE, with properties $errCode and $errMsg
     *                     updated accordingly.
     * @see https://man7.org/linux/man-pages/man2/readv.2.html The C function readv(2) behind this method.
     * @see \Swoole\Coroutine\Socket::readVector()
     * @since 4.5.7
     */
    public function readVectorAll(array $io_vector, float $timeout = 0): array|false
    {
    }

    /**
     * Send multiple strings through the socket at once.
     *
     * This is a "gather write": a single send operation writes a list of strings one after another, backed by the C
     * function writev(2). Like method send(), it may send only part of the data; use method writeVectorAll() to make
     * sure everything is sent.
     *
     * @param array $io_vector A list of non-empty strings to send, in order. It can contain at most IOV_MAX (typically
     *                         1024) elements. An exception of class \Swoole\Coroutine\Socket\Exception is thrown if
     *                         any element is not a non-empty string.
     * @param float $timeout The maximum time to wait (in seconds). If it's 0 (the default), the socket's own send
     *                       timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return int|false Returns the number of bytes sent (which can be fewer than the total length of the given
     *                   strings) on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see https://man7.org/linux/man-pages/man2/writev.2.html The C function writev(2) behind this method.
     * @see \Swoole\Coroutine\Socket::writeVectorAll()
     * @since 4.5.7
     */
    public function writeVector(array $io_vector, float $timeout = 0): int|false
    {
    }

    /**
     * Send multiple strings through the socket at once, waiting until all the data has been sent.
     *
     * This method works the same way as method writeVector(), except that it keeps sending until all the given data
     * has been sent, the connection is closed, or an error occurs.
     *
     * @param array $io_vector A list of non-empty strings to send, in order. It can contain at most IOV_MAX (typically
     *                         1024) elements. An exception of class \Swoole\Coroutine\Socket\Exception is thrown if
     *                         any element is not a non-empty string.
     * @param float $timeout The maximum time to wait (in seconds). If it's 0 (the default), the socket's own send
     *                       timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return int|false Returns the number of bytes sent on success; otherwise FALSE, with properties $errCode and
     *                   $errMsg updated accordingly.
     * @see https://man7.org/linux/man-pages/man2/writev.2.html The C function writev(2) behind this method.
     * @see \Swoole\Coroutine\Socket::writeVector()
     * @since 4.5.7
     */
    public function writeVectorAll(array $io_vector, float $timeout = 0): int|false
    {
    }

    /**
     * Send a file through the socket.
     *
     * The calling coroutine yields until the whole file (or the requested part of it) has been sent, without blocking
     * the process.
     *
     * Since Swoole 6.3.0, a negative offset or length makes this method emit a warning and return FALSE.
     *
     * @param string $file Path of the file to send. It can't be an empty string.
     * @param int $offset Offset (in bytes) in the file to start sending from. By default, sending starts from the
     *                    beginning of the file.
     * @param int $length Number of bytes to send. By default (0), everything from $offset to the end of the file is sent.
     * @return bool Returns TRUE on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @since 4.4.0
     */
    public function sendFile(string $file, int $offset = 0, int $length = 0): bool
    {
    }

    /**
     * Send data through the socket, waiting until all the data has been sent.
     *
     * Unlike method send(), this method keeps sending until the whole string has been sent, the connection is closed,
     * or an error occurs.
     *
     * @param string $data The data to send.
     * @param float $timeout The maximum time to wait (in seconds). If it's 0 (the default), the socket's own send
     *                       timeout applies (60 seconds unless changed); a negative value means waiting indefinitely.
     * @return int|false Returns the number of bytes sent on success (which can be fewer than the length of $data if
     *                   the connection is closed halfway); otherwise FALSE, with properties $errCode and $errMsg
     *                   updated accordingly.
     * @see \Swoole\Coroutine\Socket::send()
     */
    public function sendAll(string $data, float $timeout = 0): int|false
    {
    }

    /**
     * Receive a message from the socket, along with the address it was sent from.
     *
     * This method is typically used on connectionless sockets (e.g., UDP or Unix datagram sockets).
     *
     * @param mixed $peername Variable passed by reference. On success, it's set to an array with two fields in it:
     *                        "address" (the sender's IP address or Unix socket path) and "port" (the sender's port; 0
     *                        for Unix sockets). For a Unix datagram socket, "address" is an empty string when the
     *                        sender didn't bind its socket to a path; before Swoole 6.2.4, the path of an earlier
     *                        sender could be reported instead in that case.
     * @param float $timeout The maximum time to wait for a message (in seconds). If it's 0 (the default), the socket's
     *                       own receive timeout applies (60 seconds unless changed); a negative value means waiting
     *                       indefinitely.
     * @return string|false Returns the message received on success (up to 65536 bytes; an empty string when a socket
     *                      of a connection-based type has been closed by the peer); otherwise FALSE, with properties
     *                      $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::sendto()
     */
    public function recvfrom(mixed &$peername, float $timeout = 0): string|false
    {
    }

    /**
     * Send a message to a given address through the socket.
     *
     * This method is typically used on connectionless sockets (e.g., UDP or Unix datagram sockets), and doesn't
     * require the socket to be connected first.
     *
     * @param string $addr The IP address (or Unix socket path) to send the message to.
     * @param int $port The port to send the message to; use 0 for Unix sockets.
     * @param string $data The message to send.
     * @return int|false Returns the number of bytes sent on success; otherwise FALSE, with properties $errCode and
     *                   $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::recvfrom()
     */
    public function sendto(string $addr, int $port, string $data): int|false
    {
    }

    /**
     * Get a socket option.
     *
     * This method works like the PHP function \socket_get_option() of the sockets extension.
     *
     * @param int $level The protocol level at which the option resides, e.g., SOL_SOCKET, IPPROTO_IP, or IPPROTO_IPV6.
     * @param int $opt_name The option to retrieve, e.g., SO_REUSEADDR or SO_LINGER.
     * @return mixed The value of the given option: an integer for most options, or an array for structured options
     *               (e.g., SO_LINGER, SO_RCVTIMEO, SO_SNDTIMEO, or TCP_INFO). Returns FALSE on failure.
     * @see https://www.php.net/socket_get_option The PHP function \socket_get_option(), which this method mirrors.
     * @see \Swoole\Coroutine\Socket::setOption()
     */
    public function getOption(int $level, int $opt_name): mixed
    {
    }

    /**
     * Configure protocol handling on the socket, e.g., packet framing and SSL settings.
     *
     * The settings mainly affect how method \Swoole\Coroutine\Socket::recvPacket() detects packet boundaries.
     *
     * @param array $settings An array of protocol options, e.g., "open_length_check", "package_length_type",
     *                        "package_length_offset", "package_body_offset", "package_max_length", "open_eof_check",
     *                        "package_eof", and "open_ssl". Since Swoole 6.3.0, it can be an empty array (which
     *                        changes nothing); before 6.3.0, an empty array made the method fail with FALSE
     *                        returned. Since Swoole 6.2.4, leaving "package_max_length" out keeps its current value;
     *                        before 6.2.4, leaving it out reset it to the default of 2 MB on every call.
     * @return bool Returns TRUE if succeeds; otherwise FALSE. Since Swoole 6.3.0, an invalid setting (e.g., an empty
     *              "package_eof", an unknown "package_length_type", or an SSL certificate file that doesn't exist)
     *              throws a \Swoole\Exception instead; before 6.3.0, it raised a warning or a fatal error (E_ERROR).
     * @throws \Swoole\Exception When a setting is invalid (since Swoole 6.3.0).
     * @see \Swoole\Coroutine\Socket::recvPacket()
     * @since 4.4.0
     */
    public function setProtocol(array $settings): bool
    {
    }

    /**
     * Set a socket option.
     *
     * This method works like the PHP function \socket_set_option() of the sockets extension.
     *
     * @param int $level The protocol level at which the option resides, e.g., SOL_SOCKET, IPPROTO_IP, or IPPROTO_IPV6.
     * @param int $opt_name The option to set, e.g., SO_REUSEADDR or SO_LINGER.
     * @param mixed $opt_value The value to set the option to: an integer for most options, or an array for structured
     *                         options (e.g., ["l_onoff" => ..., "l_linger" => ...] for SO_LINGER, or ["sec" => ...,
     *                         "usec" => ...] for SO_RCVTIMEO and SO_SNDTIMEO). Since Swoole 6.2.0, for SO_LINGER,
     *                         SO_RCVTIMEO, and SO_SNDTIMEO, this value must actually be an array (or an object, whose
     *                         public properties are read instead): a TypeError is thrown otherwise, instead of it being
     *                         silently coerced as before. For SO_LINGER specifically, "l_onoff" and "l_linger" must each
     *                         be between 0 and 65535; a ValueError is thrown otherwise, instead of the value being
     *                         silently truncated as before. Note that, before Swoole 6.2.3, passing an object for
     *                         SO_RCVTIMEO or SO_SNDTIMEO didn't work (the object was mistakenly read as if it were an
     *                         array), so pass an array on older versions.
     * @return bool Returns TRUE on success, or FALSE on failure.
     * @see https://www.php.net/socket_set_option The PHP function \socket_set_option(), which this method mirrors.
     * @see \Swoole\Coroutine\Socket::getOption()
     */
    public function setOption(int $level, int $opt_name, mixed $opt_value): bool
    {
    }

    /**
     * Perform an SSL/TLS handshake on the socket.
     *
     * Before Swoole 6.2.0, this method was available only when Swoole was installed with configuration option
     * "--enable-openssl" included; since Swoole 6.2.0, OpenSSL support is always built in, so this method is always
     * available.
     *
     * @return bool Returns TRUE on success, or FALSE on failure.
     * @since 4.5.0
     */
    public function sslHandshake(): bool
    {
    }

    /**
     * Stop further receiving, sending, or both on the socket, without closing it.
     *
     * @param int $how One of the following constants:
     *                 - Client::SHUT_RD: Stop receiving data.
     *                 - Client::SHUT_WR: Stop sending data.
     *                 - Client::SHUT_RDWR: Stop both receiving and sending data. This is the default.
     * @return bool Returns TRUE on success; otherwise FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::close()
     */
    public function shutdown(int $how = Client::SHUT_RDWR): bool
    {
    }

    /**
     * Wake up a coroutine that is waiting on the socket, making its pending operation fail.
     *
     * Inside the coroutine that gets woken up, the pending method call on the socket (e.g., a call to method recv() or
     * send()) returns FALSE with error code SOCKET_ECANCELED.
     *
     * @param int $event The type of operation to cancel: SWOOLE_EVENT_READ for a coroutine waiting to receive data
     *                   (the default), or SWOOLE_EVENT_WRITE for a coroutine waiting to send data.
     * @return bool Returns TRUE on success, or FALSE on failure (e.g., when no coroutine is waiting on the socket for
     *              the given type of operation).
     * @since 4.4.0
     */
    public function cancel(int $event = SWOOLE_EVENT_READ): bool
    {
    }

    /**
     * Close the socket.
     *
     * A socket obtained through method \Swoole\Coroutine\Client::exportSocket() is the client's own socket, so
     * closing it really does close the client's connection too, not just the exported object. A socket obtained
     * through method \Swoole\Process::exportSocket(), on the other hand, is a duplicate of the process's pipe file
     * descriptor, so closing it does NOT close the pipe itself.
     *
     * If other coroutines are waiting on the socket (e.g., blocked in a recv() or accept() call), their operations are
     * canceled first (they fail and return FALSE). Since Swoole 6.2.6, the socket is then closed as soon as those
     * coroutines have left it. Before, it was only marked for closing: any further operation on it failed, but it
     * wasn't actually closed until the socket object itself was destroyed.
     *
     * Since Swoole 6.2.6, the underlying file descriptor is released as soon as the socket is closed: a listening
     * socket frees its port right away (so it can be listened on again), and a socket bound to a Unix socket file
     * removes that file. Before, the file descriptor was kept open until the socket object itself was destroyed.
     * Since Swoole 6.3.2, the Unix socket file is removed only when the socket is closed in the process that bound it;
     * before 6.3.2, closing a copy of the socket inherited by a child process (e.g., one started through class
     * \Swoole\Process) removed the file as well.
     *
     * Since Swoole 6.3.1, the method waits until the canceled operations of other coroutines have finished and the
     * socket is actually closed, on every platform (before 6.3.1, only native Windows builds waited). When several
     * coroutines call this method at the same time, only the first call closes the socket and returns TRUE; the other
     * calls wait for it to finish, then return FALSE with property $errCode set to SOCKET_EBADF.
     *
     * @return bool Returns TRUE when the socket gets closed. Since Swoole 6.3.1, FALSE is returned, with property
     *              $errCode set to SOCKET_EBADF, when the socket was already closed (or was closed by a concurrent
     *              call, see above); before 6.3.1, TRUE was returned in that case too. FALSE is also returned (with
     *              properties $errCode and $errMsg updated accordingly) in the rare case that waiting for the canceled
     *              operations fails, e.g., because the event loop is shutting down.
     * @see \Swoole\Coroutine\Client::exportSocket()
     * @see \Swoole\Process::exportSocket()
     */
    public function close(): bool
    {
    }

    /**
     * Get the address and port of the remote endpoint the socket is connected to.
     *
     * @return array|false If succeeds, return an array with two fields in it: "address" and "port"; otherwise, return
     *                     FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::getsockname()
     */
    public function getpeername(): array|false
    {
    }

    /**
     * Get the local address and port that the socket is bound to.
     *
     * @return array|false If succeeds, return an array with two fields in it: "address" and "port"; otherwise, return
     *                     FALSE, with properties $errCode and $errMsg updated accordingly.
     * @see \Swoole\Coroutine\Socket::getpeername()
     */
    public function getsockname(): array|false
    {
    }

    /**
     * Check if the socket is closed.
     *
     * @return bool Returns true if the socket is closed, false otherwise.
     * @since 4.8.3
     */
    public function isClosed(): bool
    {
    }

    /**
     * Create a \Swoole\Coroutine\Socket object out of an existing PHP stream.
     *
     * The stream must wrap a socket (e.g., one created by function \stream_socket_client() or \stream_socket_server()).
     *
     * Since Swoole 6.3.3, the new object works on its own duplicate of the stream's socket, so closing either one
     * leaves the other open; before, closing the object closed the stream as well. Both still read from the same
     * connection, so data received by one is no longer available to the other.
     *
     * @param resource $stream A PHP stream resource that wraps a socket.
     * @return Socket|false Returns a new \Swoole\Coroutine\Socket object on success, or FALSE if the given stream
     *                      doesn't wrap a socket or its details can't be retrieved. Since Swoole 6.3.1, FALSE is also
     *                      returned, with a warning and function swoole_last_error() returning SOCKET_EBUSY, when PHP
     *                      has already read data from the stream that hasn't been consumed yet (e.g., by \fgets()),
     *                      since the new socket reads directly from the connection and that data would be lost.
     * @see \Swoole\Coroutine\Socket::export()
     * @since 5.0.0
     */
    public static function import($stream): Socket|false
    {
    }

    /**
     * Create a PHP stream out of a copy of this socket, e.g., to hand the connection over to code that works with PHP
     * streams.
     *
     * The stream gets its own duplicate of the socket's underlying file descriptor (made with the dup(2) system call),
     * so the socket object and the stream can be closed independently of each other; the connection stays open until
     * both are closed. This is the counterpart of method import().
     *
     * @return resource|false A PHP stream resource wrapping a duplicate of the socket, or FALSE on failure (with a
     *                        warning raised, and properties $errCode and $errMsg updated when duplicating the socket
     *                        failed).
     * @see \Swoole\Coroutine\Socket::import()
     * @see https://man7.org/linux/man-pages/man2/dup.2.html
     * @since 6.3.0
     */
    public function export()
    {
    }
}
