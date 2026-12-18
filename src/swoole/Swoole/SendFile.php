<?php

declare(strict_types=1);

namespace Swoole;

/**
 * Describes a file to be sent with method \Swoole\Http\Response::sendfile() or \Swoole\Server::sendfile().
 *
 * Instead of passing the file name, offset, and length as separate arguments, the file to send (and how to send it)
 * can be described with an object of this class, which is then passed in place of the file name, e.g.,
 * ```php
 * $file = new Swoole\SendFile('/tmp/report-1234.csv');
 * $file->deleteAfterSend = true; // Delete the temporary file once it has been sent.
 * $response->sendfile($file);
 * ```
 *
 * When such an object is passed, no other argument may follow it: the offset, the length, and whether to delete the
 * file are taken from the properties of the object.
 *
 * Objects of this class can't be cloned, and their properties can't be unset.
 *
 * @not-serializable Objects of this class cannot be serialized.
 * @see \Swoole\Http\Response::sendfile()
 * @see \Swoole\Server::sendfile()
 * @since 6.3.0
 */
final class SendFile
{
    /**
     * Path of the file to send, as given to the constructor.
     *
     * @readonly
     */
    public readonly string $filename;

    /**
     * Offset in bytes from where the transfer starts. Default is 0 (from the beginning of the file). It must not be
     * negative; otherwise a \ValueError is thrown when the object is passed to a sendfile() method.
     */
    public int $offset = 0;

    /**
     * Number of bytes to send. Default is 0, meaning everything from the offset to the end of the file. It must not be
     * negative; otherwise a \ValueError is thrown when the object is passed to a sendfile() method.
     */
    public int $length = 0;

    /**
     * Whether to delete the file once Swoole is done with it (i.e., once it has been sent, or once the connection has
     * gone away before then). Default is FALSE.
     *
     * The file is deleted only when the sendfile() method accepts it for sending: when the method fails right away
     * (e.g., the file doesn't exist, or the offset/length given exceeds its size), the file is left untouched. This is
     * handy for files generated just to be sent, e.g., a temporary report, so there is no need to call unlink() on it
     * afterwards.
     *
     * Once method \Swoole\Http\Response::sendfile() has taken such an object (with this property set to TRUE) past its
     * checks, passing the object to a sendfile() method again throws an \Error (even if this property has been set back
     * to FALSE in the meantime), since the file belongs to that earlier transfer now.
     */
    public bool $deleteAfterSend = false;

    /**
     * Create an object describing a file to send.
     *
     * @param string $filename Path of the file to send. It must not be empty or contain null bytes; otherwise a
     *                         \ValueError is thrown.
     * @throws \ValueError When $filename is empty or contains null bytes.
     * @throws \Error When the constructor is called more than once on the same object.
     */
    public function __construct(string $filename)
    {
    }
}
