<?php

declare(strict_types=1);

namespace Swoole\Client;

/**
 * The exception class reserved for the synchronous client \Swoole\Client.
 *
 * Since Swoole 4.5.8, this class is registered but not thrown anywhere by Swoole: errors in \Swoole\Client are
 * reported through PHP warnings and the client's $errCode property instead.
 *
 * This class is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
 *
 * @see \Swoole\Client
 * @see \Swoole\Client::$errCode
 */
class Exception extends \Swoole\Exception
{
}
