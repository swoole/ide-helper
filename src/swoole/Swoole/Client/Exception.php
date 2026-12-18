<?php

declare(strict_types=1);

namespace Swoole\Client;

/**
 * The exception class reserved for the synchronous client \Swoole\Client.
 *
 * Since Swoole 4.5.8, this class is registered but not thrown anywhere by Swoole: errors in \Swoole\Client are
 * reported through PHP warnings and the client's $errCode property instead. (Since Swoole 6.3.0, an invalid client
 * setting throws an exception, but of the base class \Swoole\Exception, not of this class.)
 *
 * In native Windows builds of Swoole (supported since 6.3.0), this class is available since Swoole 6.3.2; Swoole 6.3.0
 * and 6.3.1 didn't register it there.
 *
 * @see \Swoole\Client
 * @see \Swoole\Client::$errCode
 */
class Exception extends \Swoole\Exception
{
}
