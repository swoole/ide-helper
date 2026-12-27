<?php

declare(strict_types=1);

namespace Swoole\WebSocket;

/**
 * A WebSocket server.
 *
 * It extends the HTTP server, since every WebSocket connection starts life as an HTTP request that asks to be upgraded
 * to the WebSocket protocol. On top of the HTTP server's callbacks, this class dispatches events "open" (a client has
 * completed the handshake), "message" (a frame has arrived), and, optionally, "handshake" (to take over the handshake
 * yourself).
 *
 * Since Swoole 6.1.14, a compressed message (see setting "websocket_compression") that would grow larger than setting
 * "package_max_length" once decompressed is dropped instead of being passed to the "message" callback: a warning is
 * written to Swoole's log, and the connection stays open. This protects the server from small messages that expand to
 * a huge size when decompressed (a so-called "compression bomb").
 *
 * Since Swoole 6.1.14, frames are passed to the "message" callback only once the handshake response has been sent.
 * Before, a frame that a client sent while a "handshake" callback was still running (e.g., one that yields with
 * \Swoole\Coroutine::sleep()) could reach the "message" callback even when the callback rejected the handshake
 * afterwards.
 *
 * Since Swoole 6.1.15, data still arriving on a WebSocket connection that is closing is dropped (security fix).
 * Before, it could be handled as a new HTTP request.
 *
 * @not-serializable Objects of this class cannot be serialized, unless PHP is compiled with Zend Thread Safety (ZTS)
 *                   enabled and Swoole is installed with the "--enable-swoole-thread" configuration option, in
 *                   which case they are serializable so that they can be handed over to worker threads.
 * @see \Swoole\WebSocket\Frame
 * @see \Swoole\Http\Server
 */
class Server extends \Swoole\Http\Server
{
    /**
     * Send data to a client over an established WebSocket connection.
     *
     * Note that sending a close frame through this method does not close the connection; use method
     * \Swoole\WebSocket\Server::disconnect() when the intent is to close the connection.
     *
     * @param int $fd Session ID of the client to send the data to.
     * @param Frame|string $data The data to send. Pass a \Swoole\WebSocket\Frame object to control every detail of the
     *                           frame, in which case parameters $opcode and $flags are ignored.
     * @param int $opcode Type of the frame to send, telling the client how to interpret the data. Swoole defines the
     *                    opcodes of the WebSocket protocol as SWOOLE_WEBSOCKET_OPCODE_* constants; text and binary
     *                    frames are the two ordinary choices.
     * @param int $flags Frame flags, as a bitmask of the SWOOLE_WEBSOCKET_FLAG_* constants. The default,
     *                   SWOOLE_WEBSOCKET_FLAG_FIN, marks the frame as the last one of a message; leave it out when
     *                   sending a message split into several frames.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., the session doesn't exist, the connection is
     *              not an established WebSocket connection, or the server is not running). Since Swoole 6.1.11, a
     *              control frame (close, ping, or pong) can't be sent with a payload longer than 125 bytes, as the
     *              WebSocket protocol requires; such a frame makes the method fail with function swoole_last_error()
     *              reporting SWOOLE_ERROR_WEBSOCKET_PACK_FAILED. A control frame is always sent marked final, whatever
     *              $flags says.
     * @see \Swoole\WebSocket\Server::disconnect()
     * @see \Swoole\WebSocket\Server::ping()
     * @see SWOOLE_WEBSOCKET_OPCODE_TEXT
     * @see SWOOLE_WEBSOCKET_FLAG_FIN
     */
    public function push(int $fd, Frame|string $data, int $opcode = SWOOLE_WEBSOCKET_OPCODE_TEXT, int $flags = SWOOLE_WEBSOCKET_FLAG_FIN): bool
    {
    }

    /**
     * Close a WebSocket connection by sending a close frame to the client first.
     *
     * Unlike method \Swoole\Server::close(), which drops the connection right away, this method performs the closing
     * handshake the WebSocket protocol asks for: it tells the client why the connection is going away, and only then
     * closes it.
     *
     * @param int $fd Session ID of the client to disconnect.
     * @param int $code Close status code telling the client why the connection is being closed. Swoole defines the
     *                  status codes of the WebSocket protocol as SWOOLE_WEBSOCKET_CLOSE_* constants.
     * @param string $reason A short, human-readable explanation of why the connection is being closed. It must not
     *                       exceed 125 bytes; a longer reason makes the method fail with a warning raised and
     *                       FALSE returned.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., the session doesn't exist, or the server is not
     *              running).
     * @see \Swoole\WebSocket\Server::push()
     * @see \Swoole\Server::close()
     * @see SWOOLE_WEBSOCKET_CLOSE_NORMAL
     */
    public function disconnect(int $fd, int $code = SWOOLE_WEBSOCKET_CLOSE_NORMAL, string $reason = ''): bool
    {
    }

    /**
     * Send a ping frame to a client to check that the connection is still alive.
     *
     * A client is expected to answer with a pong frame carrying the same payload back. Swoole answers incoming ping
     * frames automatically, so a server normally uses this method only to check on quiet connections itself.
     *
     * @param int $fd Session ID of the client to ping.
     * @param string $data Payload to put in the ping frame, which the client is expected to echo back in its pong
     *                     frame. It must not exceed 125 bytes, as the WebSocket protocol requires of control frames;
     *                     since Swoole 6.1.11, a longer payload makes the method fail with FALSE returned and function
     *                     swoole_last_error() reporting SWOOLE_ERROR_WEBSOCKET_PACK_FAILED.
     * @return bool Return TRUE on success, or FALSE when failed (e.g., the session doesn't exist, or the server is not
     *              running).
     * @see \Swoole\WebSocket\Server::push()
     * @see \Swoole\WebSocket\Server::disconnect()
     * @see SWOOLE_WEBSOCKET_OPCODE_PING
     * @since 6.1.0
     */
    public function ping(int $fd, string $data = ''): bool
    {
    }

    /**
     * Check whether a client has an established WebSocket connection.
     *
     * It returns FALSE for a session that exists but hasn't finished the WebSocket handshake yet, as well as for one
     * that is already closed or closing.
     *
     * @param int $fd Session ID of the client to check.
     * @return bool TRUE when the client has an established WebSocket connection, or FALSE otherwise.
     * @see \Swoole\WebSocket\Server::push()
     */
    public function isEstablished(int $fd): bool
    {
    }

    /**
     * Encode data into a WebSocket frame, as a binary string ready to be written to a socket.
     *
     * This is useful when the frame is to be sent through something other than method
     * \Swoole\WebSocket\Server::push(), e.g., a raw \Swoole\Coroutine\Socket object.
     *
     * @param Frame|string $data The data to encode. Pass a \Swoole\WebSocket\Frame object to control every detail of
     *                           the frame, in which case parameters $opcode and $flags are ignored.
     * @param int $opcode Type of the frame, telling the receiver how to interpret the data. Swoole defines the opcodes
     *                    of the WebSocket protocol as SWOOLE_WEBSOCKET_OPCODE_* constants.
     * @param int $flags Frame flags, as a bitmask of the SWOOLE_WEBSOCKET_FLAG_* constants.
     * @return string The encoded frame. An empty string comes back when the frame can't be encoded, with a warning
     *                raised, e.g., when the opcode given is out of range or (since Swoole 6.1.11) when a control frame
     *                — close, ping, or pong — has a payload longer than 125 bytes, as the WebSocket protocol
     *                requires. A control frame is always encoded marked final (SWOOLE_WEBSOCKET_FLAG_FIN), whatever
     *                $flags says.
     * @see \Swoole\WebSocket\Server::unpack()
     * @see \Swoole\WebSocket\Frame::pack()
     * @alias This method has an alias of \Swoole\WebSocket\Frame::pack().
     */
    public static function pack(Frame|string $data, int $opcode = SWOOLE_WEBSOCKET_OPCODE_TEXT, int $flags = SWOOLE_WEBSOCKET_FLAG_FIN): string
    {
    }

    /**
     * Decode a binary WebSocket frame back into a \Swoole\WebSocket\Frame object.
     *
     * Since Swoole 6.1.0, a compressed frame (one with flag SWOOLE_WEBSOCKET_FLAG_RSV1 set) is decompressed, so
     * property $data of the returned frame holds the original payload; when that fails (e.g., the payload isn't valid
     * compressed data, or Swoole was built without zlib), FALSE is returned. Before Swoole 6.1.0, the payload was
     * returned still compressed.
     *
     * @param string $data The encoded frame to decode, as produced by method \Swoole\WebSocket\Server::pack().
     * @return Frame|false The decoded frame (a \Swoole\WebSocket\CloseFrame object when the data holds a close
     *                     frame), or FALSE when the data isn't a complete, well-formed WebSocket frame (since Swoole
     *                     6.1.11, that includes a control frame — close, ping, or pong — marked as compressed, which
     *                     the WebSocket protocol forbids). Swoole itself
     *                     declares the return type as \Swoole\WebSocket\Frame (that's what reflection reports), but
     *                     the method does return FALSE in that case, so the stub declares it as Frame|false.
     * @see \Swoole\WebSocket\Server::pack()
     * @see \Swoole\WebSocket\Frame::unpack()
     * @see \Swoole\WebSocket\CloseFrame
     * @alias This method has an alias of \Swoole\WebSocket\Frame::unpack().
     */
    public static function unpack(string $data): Frame|false
    {
    }
}
