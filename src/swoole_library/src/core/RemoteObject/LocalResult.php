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

/** @internal Returning false delegates the operation to the original remote object. */
interface LocalResult
{
    public function call(string $method, array $args, mixed &$result): bool;
}
