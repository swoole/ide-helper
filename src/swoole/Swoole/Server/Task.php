<?php

declare(strict_types=1);

namespace Swoole\Server;

/**
 * A Task object represents a task dispatched to a task worker process.
 *
 * It is passed to the onTask event callback as the second argument when the server runs with option
 * \Swoole\Constant::OPTION_TASK_OBJECT or option \Swoole\Constant::OPTION_TASK_ENABLE_COROUTINE enabled. Otherwise,
 * the same information is passed to the callback as multiple separate arguments (the task ID, the ID of the worker
 * process that dispatched the task, and the task data).
 *
 * Note that turning on option \Swoole\Constant::OPTION_EVENT_OBJECT turns on option
 * \Swoole\Constant::OPTION_TASK_OBJECT as well, so it makes the onTask callback receive a Task object too.
 *
 * This class is not available in native Windows builds of Swoole, which Swoole supports since 6.3.0.
 *
 * @see \Swoole\Constant::OPTION_EVENT_OBJECT
 * @see \Swoole\Constant::OPTION_TASK_OBJECT
 * @see \Swoole\Constant::OPTION_TASK_ENABLE_COROUTINE
 * @see \Swoole\Server::task()
 * @not-serializable Objects of this class cannot be serialized.
 */
final class Task
{
    /**
     * The task data, exactly as it was passed to method \Swoole\Server::task() (or alike).
     *
     * The task data is serialized before being sent to the task worker process, and unserialized before being assigned
     * to this property. Therefore, the task data must be serializable.
     *
     * @see \Swoole\Server::task()
     */
    public mixed $data;

    /**
     * The time when the task was dispatched.
     *
     * The value is in the same format as the return value of PHP function `microtime(true)`. i.e., the value is a float
     * representing the time in seconds since the Unix epoch accurate to the nearest microsecond.
     */
    public float $dispatch_time = 0;

    /**
     * ID of the task.
     *
     * Task IDs are taken from an incremental counter local to the process dispatching the task; therefore, a task ID
     * is unique within that process only, and tasks dispatched from different processes may have the same task ID.
     */
    public int $id = -1;

    /**
     * ID of the worker process that dispatched the task.
     */
    public int $worker_id = -1;

    /**
     * Bit flags describing how the task was dispatched and how it should be replied to. e.g., whether the task was
     * dispatched from a coroutine, whether a result is expected back, and whether a callback function was given to
     * handle the result. The flags are set and used by Swoole internally.
     */
    public int $flags = 0;

    /**
     * Send the result of the task back to the event worker process that dispatched it.
     *
     * Calling this method delivers the result back to the dispatching event worker process, where the onFinish event
     * callback (or the finish callback function passed to method \Swoole\Server::task(), if any) is triggered, or
     * where a call to method \Swoole\Server::taskwait() (and alike) waiting for the result gets it returned. Returning
     * a non-null value from the onTask event callback has the same effect as calling this method.
     *
     * @param mixed $data Serializable data of the task result.
     * @return bool Returns true on success, or false on failure.
     * @see \Swoole\Server::finish()
     * @see \Swoole\Server::task()
     * @see \Swoole\Server::taskwait()
     */
    public function finish(mixed $data): bool
    {
    }

    /**
     * Pack task data into the binary message format Swoole uses internally to deliver a task to a task worker process.
     *
     * Data of any type other than string is serialized first. The packed message is flagged as a task that expects no
     * reply. When the data is too large to fit into a single message, it is written into a temporary file instead
     * (under the directory set by server option \Swoole\Constant::OPTION_TASK_TMPDIR), and the packed message only
     * refers to that file. Use method \Swoole\Server\Task::unpack() to get the original data back.
     *
     * @param mixed $data Task data to be packed. Any value other than a string must be serializable.
     * @return string|false The packed task data. Returns false if the data can't be serialized.
     * @see \Swoole\Server\Task::unpack()
     */
    public static function pack(mixed $data): string|false
    {
    }

    /**
     * Unpack task data packed by method \Swoole\Server\Task::pack(), returning the original data.
     *
     * Data that was serialized while being packed is unserialized again, and data stored in a temporary file is read
     * back from that file.
     *
     * Since Swoole 6.3.0, the given string is checked before it is unpacked: a string that is too short to be packed
     * task data, or whose size doesn't match the size recorded in it, makes this method emit a warning ("invalid task
     * package") and return false.
     *
     * @param string $data The packed task data, as returned by method \Swoole\Server\Task::pack().
     * @return mixed The unpacked data. Returns false if the data isn't valid packed task data or can't be unpacked.
     * @see \Swoole\Server\Task::pack()
     * @since 5.0.1
     */
    public static function unpack(string $data): mixed
    {
    }
}
