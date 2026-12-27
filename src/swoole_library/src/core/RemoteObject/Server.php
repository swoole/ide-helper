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

use Swoole\Atomic\Long;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Swoole\Http\Server as HttpServer;
use Swoole\RemoteObject;

class Server
{
    public const DEFAULT_PORT = 9567;

    private const HANDLERS = [
        '_new', '_clone', '_call_function', '_call_method', '_read_property', '_write_property',
        '_isset_property', '_unset_property', '_ping', '_destroy', '_destroy_batch', '_to_string',
        '_iterate', '_offset_get', '_offset_set', '_offset_unset', '_offset_exists',
    ];

    private readonly HttpServer $server;

    private array $objects = [];

    /** @var array<int, \Iterator> */
    private array $iterators = [];

    /** @var array<int, array{objects: array<int, true>, requests: int, closed: bool}> */
    private array $connections = [];

    /** @var array<int, int> */
    private array $objectConnections = [];

    private array $allowedClasses = [];

    private array $allowedFunctions = [];

    private readonly Long $nextObjectId;

    private string $apiKey = '';

    public function __construct(string $host = '127.0.0.1', int $port = self::DEFAULT_PORT, array $options = [])
    {
        if (!isset($options['api_key']) || !is_string($options['api_key']) || $options['api_key'] === '') {
            throw new Exception('Remote object servers require a nonempty api_key');
        }
        $this->apiKey = $options['api_key'];
        unset($options['api_key']);
        $options += SWOOLE_LIBRARY_REMOTE_OBJECT_CONFIG;
        // By default, thread mode is used, and when viewed with ps, only one process will be displayed.
        $server_mode = $options['server_mode'] ?? (defined('SWOOLE_THREAD') ? SWOOLE_THREAD : SWOOLE_BASE);
        $socket_type = $options['socket_type'] ?? SWOOLE_SOCK_TCP;
        if ($server_mode === SWOOLE_PROCESS
            && ((int) ($options['dispatch_mode'] ?? SWOOLE_DISPATCH_FDMOD) !== SWOOLE_DISPATCH_FDMOD
                || isset($options['dispatch_func']))) {
            throw new Exception('Remote objects require dispatch_mode=SWOOLE_DISPATCH_FDMOD without a custom dispatch_func');
        }
        $server      = new HttpServer($host, $port, $server_mode, $socket_type);
        unset($options['server_mode'], $options['socket_type']);

        if (isset($options['allowed_classes'])) {
            if (!is_array($options['allowed_classes'])) {
                throw new Exception('allowed_classes must be an array');
            }
            $this->allowedClasses = array_flip($options['allowed_classes']);
            unset($options['allowed_classes']);
        }

        if (isset($options['allowed_functions'])) {
            if (!is_array($options['allowed_functions'])) {
                throw new Exception('allowed_functions must be an array');
            }
            $this->allowedFunctions = array_flip($options['allowed_functions']);
            unset($options['allowed_functions']);
        }

        if ($options) {
            $server->set($options);
        }
        $server->on('request', $this->onRequest(...));
        $server->on('close', $this->onClose(...));
        $server->on('start', $this->onStart(...));
        $this->server       = $server;
        $this->nextObjectId = new Long(1);
    }

    public function start(): bool
    {
        return $this->server->start();
    }

    public function onStart(): void
    {
        echo "The remote-object server is started at http://{$this->server->host}:{$this->server->port}\n";
    }

    public function onRequest(Request $request, Response $response): void
    {
        $ctx = new Context($request, $response);
        if (!hash_equals($this->apiKey, $request->header['x-api-key'] ?? '')) {
            $response->status(403);
            $ctx->end(['code' => -3, 'msg' => 'invalid api key']);
            return;
        }
        $fd = $request->fd;
        if (!isset($this->connections[$fd])) {
            // HttpClient can reconnect inside post(). Never dispatch a previous socket's object IDs.
            if (isset($request->header[Context::PIN_HEADER])) {
                $ctx->end(['code' => -4, 'msg' => 'The pinned remote object connection was lost']);
                return;
            }
            $response->header(Context::PIN_HEADER, '1');
            $response->header(Context::RAW_HEADER, Context::RAW_PREFIX);
            $this->connections[$fd] = ['objects' => [], 'requests' => 0, 'closed' => false];
        }
        $this->connections[$fd]['requests']++;
        try {
            $method = $ctx->getHandler();
            if (in_array($method, self::HANDLERS, true)) {
                if (isset($request->post['release'])) {
                    $ids          = $this->releaseIds($ctx, 'release');
                    $ctx->release = fn () => $this->releaseObjects($ids);
                }
                $this->{$method}($ctx);
            } else {
                $ctx->end(['code' => -1, 'msg' => 'invalid request']);
            }
        } catch (\Throwable $e) {
            $ctx->end(['code' => -2, 'exception' => [
                'message' => $e->getMessage(),
                'code'    => $e->getCode(),
                'class'   => $e::class,
            ]]);
        } finally {
            $this->connections[$fd]['requests']--;
            if ($this->connections[$fd]['closed'] && $this->connections[$fd]['requests'] === 0) {
                $this->releaseConnection($fd);
            }
        }
    }

    public function onClose(HttpServer $server, int|\Swoole\Server\Event $fd, int $reactorId = -1): void
    {
        if ($fd instanceof \Swoole\Server\Event) {
            $fd = $fd->fd;
        }
        if (!isset($this->connections[$fd])) {
            return;
        }
        $this->connections[$fd]['closed'] = true;
        // A suspended request can still create or return objects after the connection closes.
        if ($this->connections[$fd]['requests'] === 0) {
            $this->releaseConnection($fd);
        }
    }

    private function releaseConnection(int $fd): void
    {
        $objects = $this->connections[$fd]['objects'];
        unset($this->connections[$fd]);
        $this->releaseObjects(array_keys($objects));
    }

    private function releaseObjects(array $objects): void
    {
        foreach ($objects as $objectId) {
            try {
                $this->releaseObject($objectId);
            } catch (\Throwable $e) {
                error_log("Failed to release remote object[#{$objectId}]: " . $e->getMessage());
            }
        }
    }

    private function releaseObject(int $objectId): void
    {
        if (!isset($this->objectConnections[$objectId])) {
            return;
        }
        $fd = $this->objectConnections[$objectId];
        // Remove ownership before running user destructors, which can throw or suspend.
        unset($this->objectConnections[$objectId], $this->connections[$fd]['objects'][$objectId]);
        try {
            unset($this->iterators[$objectId]);
        } finally {
            unset($this->objects[$objectId]);
        }
    }

    /**
     * @param object|resource $object
     */
    private function addObject(Context $ctx, mixed $object): int
    {
        // The spl_object_id/spl_object_hash cannot be used,
        // as the IDs they generate will be reused after the objects are destroyed.
        $object_id                                     = $this->nextObjectId->add();
        $this->objects[$object_id]                     = $object;
        $fd                                            = $ctx->request->fd;
        $this->connections[$fd]['objects'][$object_id] = true;
        $this->objectConnections[$object_id]           = $fd;
        return $object_id;
    }

    private function marshal(Context $ctx, mixed $data): mixed
    {
        if (is_object($data) || is_resource($data)) {
            $object_id = $this->addObject($ctx, $data);
            return RemoteObject::marshal($object_id, $ctx->getCoroutineId(), $ctx->getClientId());
        }
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->marshal($ctx, $value);
            }
        }
        return $data;
    }

    private function resolveObject(int|string $objectId): mixed
    {
        if (!isset($this->objects[$objectId])) {
            throw new Exception("object[#{$objectId}] not found");
        }
        return $this->objects[$objectId];
    }

    private function decodeValue(Context $ctx, string $name): mixed
    {
        return $this->unmarshal($ctx->getDataParam($name));
    }

    private function decodeArguments(Context $ctx, string $key = 'args'): array
    {
        $args = $this->decodeValue($ctx, $key);
        if (!is_array($args)) {
            throw new Exception('args must be an array');
        }
        return $args;
    }

    private function unmarshal(mixed $data): mixed
    {
        if ($data instanceof RemoteObject) {
            return $this->resolveObject($data->getObjectId());
        }
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->unmarshal($value);
            }
            return $data;
        }
        return $data;
    }

    /**
     * @throws Exception
     */
    private function _new(Context $ctx): void
    {
        $class = trim($ctx->getParam('class'), '\ ');
        if (count($this->allowedClasses) > 0 && !isset($this->allowedClasses[$class])) {
            throw new Exception("class[{$class}] not allowed");
        }
        $class     = '\\' . $class;
        $args      = $this->decodeArguments($ctx);
        $obj       = new $class(...$args);
        $object_id = $this->addObject($ctx, $obj);
        $ctx->end(['code' => 0, 'object' => $object_id]);
    }

    private function _clone(Context $ctx): void
    {
        $object    = $this->resolveObject($ctx->getParam('object'));
        $object    = clone $object;
        $object_id = $this->addObject($ctx, $object);
        $ctx->end(['code' => 0, 'object' => $object_id]);
    }

    private function _call_function(Context $ctx): void
    {
        $fn = trim($ctx->getParam('function'), '\ ');
        if (count($this->allowedFunctions) > 0 && !isset($this->allowedFunctions[$fn])) {
            throw new Exception("function[{$fn}] not allowed");
        }
        $args = $this->decodeArguments($ctx);
        $fn   = '\\' . $fn;
        if (!function_exists($fn)) {
            throw new Exception("function[{$fn}] not found");
        }
        $result = $fn(...$args);
        $ctx->end(['code' => 0, 'result' => $this->marshal($ctx, $result)]);
    }

    /**
     * @throws Exception
     */
    private function _call_method(Context $ctx): void
    {
        $obj             = $this->resolveObject($ctx->getParam('object'));
        $method          = $ctx->getParam('method');
        $adapter         = Adapter::forObject($obj);
        // Only a registered target can consume encoded arguments. Older peers require plain args.
        $key             = $adapter !== null && isset($ctx->request->post['encodedArgs']) ? 'encodedArgs' : 'args';
        $args            = $this->decodeArguments($ctx, $key);
        $reply           = $adapter === null ? ['result' => $obj->{$method}(...$args)] : $adapter::invoke($obj, $method, $args, $ctx);
        $reply['result'] = $this->marshal($ctx, $reply['result']);
        $ctx->end(['code' => 0] + $reply);
    }

    /**
     * @throws Exception
     */
    private function _read_property(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $property  = $ctx->getParam('property');
        $result    = $obj->{$property};
        $ctx->end(['code' => 0, 'property' => $this->marshal($ctx, $result)]);
    }

    /**
     * @throws Exception
     */
    private function _write_property(Context $ctx): void
    {
        $obj              = $this->resolveObject($ctx->getParam('object'));
        $property         = $ctx->getParam('property');
        $value            = $this->decodeValue($ctx, 'value');
        $obj->{$property} = $value;
        $ctx->end(['code' => 0]);
    }

    /**
     * @throws Exception
     */
    private function _isset_property(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $property  = $ctx->getParam('property');
        $ctx->end(['code' => 0, 'value' => isset($obj->{$property})]);
    }

    /**
     * @throws Exception
     */
    private function _unset_property(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $property  = $ctx->getParam('property');
        unset($obj->{$property});
        $ctx->end(['code' => 0]);
    }

    private function _ping(Context $ctx): void
    {
        $ctx->end(['code' => 0]);
    }

    /**
     * @throws Exception
     */
    private function _destroy(Context $ctx): void
    {
        $object_id = $ctx->getParam('object');
        $this->resolveObject($object_id);
        $this->releaseObject((int) $object_id);
        $ctx->end(['code' => 0]);
    }

    private function _destroy_batch(Context $ctx): void
    {
        $this->releaseObjects($this->releaseIds($ctx, 'objects'));
        $ctx->end(['code' => 0]);
    }

    private function releaseIds(Context $ctx, string $field): array
    {
        $objects = $ctx->getDataParam($field);
        if (!is_array($objects)) {
            throw new Exception("{$field} must be an array");
        }
        if ($field === 'release' && count($objects) > Context::RELEASE_BATCH_SIZE) {
            throw new Exception('Exceeded the attached release batch size');
        }
        foreach ($objects as $key => $objectId) {
            if (!is_int($objectId) || $objectId <= 0) {
                throw new Exception('object IDs must be positive integers');
            }
            // Resolve ownership before this request can allocate new object IDs.
            if (($this->objectConnections[$objectId] ?? null) !== $ctx->request->fd) {
                unset($objects[$key]);
            }
        }
        return $objects;
    }

    private function _to_string(Context $ctx): void
    {
        $obj = $this->resolveObject($ctx->getParam('object'));
        $ctx->end(['code' => 0, 'value' => (string) $obj]);
    }

    private function _iterate(Context $ctx): void
    {
        $object_id = $ctx->getParam('object');
        $iterator  = $this->resolveObject($object_id);
        $method    = $ctx->getParam('method');
        $adapter   = Adapter::forIterator($iterator, $method);
        if ($adapter !== null) {
            $ctx->end(['code' => 0] + $adapter::iterate($iterator, $ctx));
            return;
        }
        if (!in_array($method, ['rewind', 'valid', 'current', 'key', 'next'], true)) {
            throw new Exception("invalid iterator method[{$method}]");
        }
        if ($iterator instanceof \IteratorAggregate) {
            // Each traversal gets a fresh iterator; a Generator cannot necessarily be rewound and reused.
            if ($method === 'rewind' || !isset($this->iterators[$object_id])) {
                $this->iterators[$object_id] = new \IteratorIterator($iterator);
            }
            $iterator = $this->iterators[$object_id];
        } elseif (!$iterator instanceof \Iterator) {
            throw new Exception("object[#{$object_id}] is not an iterator");
        }
        $result = $iterator->{$method}();
        $ctx->end(['code' => 0, 'result' => $this->marshal($ctx, $result)]);
    }

    // The four offset handlers go through the ArrayAccess implementation of the object. An object without one gets
    // the property access these handlers used to do for every object, so that nothing relying on that breaks.

    private function _offset_get(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $offset    = $this->decodeValue($ctx, 'offset');
        $result    = $obj instanceof \ArrayAccess ? $obj[$offset] : $obj->{$offset};
        $ctx->end(['code' => 0, 'value' => $this->marshal($ctx, $result)]);
    }

    private function _offset_set(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $offset    = $this->decodeValue($ctx, 'offset');
        $value     = $this->decodeValue($ctx, 'value');
        if ($obj instanceof \ArrayAccess) {
            $obj[$offset] = $value;
        } else {
            $obj->{$offset} = $value;
        }
        $ctx->end(['code' => 0]);
    }

    private function _offset_unset(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $offset    = $this->decodeValue($ctx, 'offset');
        if ($obj instanceof \ArrayAccess) {
            unset($obj[$offset]);
        } else {
            unset($obj->{$offset});
        }
        $ctx->end(['code' => 0]);
    }

    private function _offset_exists(Context $ctx): void
    {
        $obj       = $this->resolveObject($ctx->getParam('object'));
        $offset    = $this->decodeValue($ctx, 'offset');
        $result    = $obj instanceof \ArrayAccess ? isset($obj[$offset]) : isset($obj->{$offset});
        $ctx->end(['code' => 0, 'value' => $this->marshal($ctx, $result)]);
    }
}
