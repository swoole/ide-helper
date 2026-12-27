<?php
/**
 * This file is part of Swoole.
 *
 * @link     https://www.swoole.com
 * @contact  team@swoole.com
 * @license  https://github.com/swoole/library/blob/master/LICENSE
 */

declare(strict_types=1);

namespace Swoole\RemoteObject;

use Swoole\RemoteObject;

/** @internal A local proxy owns its resolved object. Only that object releases the remote ID. */
interface LocalProxy extends LocalResult
{
    public function resolve(): RemoteObject;
}
