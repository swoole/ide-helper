<?php
/**
 * This file is part of Swoole.
 *
 * @link     https://www.swoole.com
 * @contact  team@swoole.com
 * @license  https://github.com/swoole/library/blob/master/LICENSE
 */

declare(strict_types=1);

namespace Swoole\Database;

/**
 * A lost connection is reported without replaying an ambiguous call. A later explicit call reconnects.
 * setRetryOnLostConnection(true) opts in to replay outside transactions; only use it for repeatable work.
 * Pools restore the policy from PDOConfig::withRetryOnLostConnection() on every checkout.
 *
 * @method \PDO __getObject()
 * @method bool beginTransaction()
 * @method bool commit()
 * @method ?string errorCode()
 * @method array<int, mixed> errorInfo()
 * @method int|false exec(string $statement)
 * @method mixed getAttribute(int $attribute)
 * @method list<string> getAvailableDrivers()
 * @method bool inTransaction()
 * @method string|false lastInsertId(?string $name = null)
 * @method \PDOStatement|false prepare(string $query, array<int, mixed> $options = [])
 * @method \PDOStatement|false query(string $query, ?int $fetchMode = null, ...mixed $fetchModeArgs)
 * @method string|false quote(string $string, int $type = \PDO::PARAM_STR)
 * @method bool rollBack()
 * @method bool setAttribute(int $attribute, mixed $value)
 */
class PDOProxy extends ObjectProxy
{
    /** @var \PDO */
    protected $__object;

    protected array $setAttributeContext = [];

    /** @var callable */
    protected $constructor;

    protected int $round = 0;

    protected bool $retryOnLostConnection = false;

    /**
     * Whether the connection is inside a transaction, as PDO reported it right after the last call that reached the
     * server and could start or end one: exec(), query(), beginTransaction(), commit() and rollBack() of the proxy,
     * and execute() of its statements. It is what inTransaction() reports, and it decides whether a call that runs
     * into a lost connection may reconnect.
     *
     * PDO is not asked before the call: on PostgreSQL a connection found dead by any call, a destructor included,
     * is reported as inside a transaction from then on, which says nothing about the transaction before it died.
     */
    protected bool $openTransaction = false;

    /**
     * Whether the connection was lost and not replaced yet: a lost connection reported inside a transaction, which
     * is not retried, or a reconnect that failed. PDO keeps reporting such a connection as inside a transaction, so
     * the state PDO reports cannot tell it; the next call reconnects first.
     */
    protected bool $lost = false;

    public function __construct(callable $constructor)
    {
        parent::__construct($constructor());
        $this->__object->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->constructor = $constructor;
    }

    public function __call(string $name, array $arguments)
    {
        if ($this->lost) {
            if (in_array(strtolower($name), ['errorinfo', 'errorcode'], true)) {
                // Diagnostics belong to the failed call, so reading them must not reconnect and clear them.
                return $this->__object->{$name}(...$arguments);
            }
            if (strcasecmp($name, 'rollBack') === 0) {
                // The transaction died with the connection, and the server has rolled it back. Nothing to send.
                return true;
            }
            $this->reconnect();
        }

        // The calls that can start or end a transaction, by hand as well: exec('BEGIN') and query('COMMIT') included.
        $changesTransaction = in_array(strtolower($name), ['exec', 'query', 'begintransaction', 'commit', 'rollback'], true);
        try {
            $ret = $this->__object->{$name}(...$arguments);
        } catch (\PDOException $e) {
            if (!DetectsLostConnections::causedByLostConnection($e)) {
                if ($changesTransaction) {
                    // The server answered, so the state PDO reports is the real one.
                    $this->openTransaction = $this->__object->inTransaction();
                }
                throw $e;
            }
            if ($this->openTransaction || !$this->retryOnLostConnection) {
                // The transaction died with the connection. The caller is told, and the next call reconnects.
                $this->markAsLost();
                throw $e;
            }
            $this->reconnect();
            $ret = $this->__object->{$name}(...$arguments);
        }
        // ERRMODE_SILENT and ERRMODE_WARNING report a lost connection as false plus errorInfo(), not as an exception.
        // A false that is a lost connection is retried the same way; any other false is the caller's error.
        if ($ret === false && !$this->lost && self::errorInfoIsLostConnection($this->__object->errorInfo())) {
            if ($this->openTransaction || !$this->retryOnLostConnection) {
                $this->markAsLost();
                return false;
            }
            $this->reconnect();
            $ret = $this->__object->{$name}(...$arguments);
        }
        if ($changesTransaction) {
            $this->openTransaction = $this->__object->inTransaction();
        }

        // Not a statement but false when the call failed and the error mode is not the exception one.
        if ($ret instanceof \PDOStatement && (strcasecmp($name, 'prepare') === 0 || strcasecmp($name, 'query') === 0)) {
            $ret = new PDOStatementProxy($ret, $this);
        }

        return $ret;
    }

    /** Opt in only when repeating the operation cannot duplicate effects. */
    public function setRetryOnLostConnection(bool $retry): void
    {
        $this->retryOnLostConnection = $retry;
    }

    public function shouldRetryOnLostConnection(): bool
    {
        return $this->retryOnLostConnection;
    }

    public function getRound(): int
    {
        return $this->round;
    }

    public function reconnect(): void
    {
        // Stays set when the constructor throws, e.g. while the server restarts: the next call tries again.
        $this->lost = true;
        parent::__construct(($this->constructor)());
        $this->lost            = false;
        $this->openTransaction = false;
        $this->__object->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->round++;
        /* restore context */
        foreach ($this->setAttributeContext as $attribute => $value) {
            $this->__object->setAttribute($attribute, $value);
        }
    }

    public function setAttribute(int $attribute, mixed $value): bool
    {
        $this->setAttributeContext[$attribute] = $value;
        return $this->__object->setAttribute($attribute, $value);
    }

    /**
     * Whether the connection is inside a transaction: one begun with beginTransaction() or by hand, e.g. with
     * exec('BEGIN'), and not ended, by commit() or rollBack(), by exec('COMMIT'), or by a statement that commits
     * implicitly. It is the state PDO reported after the last call that could start or end a transaction, and false
     * for a connection known to be lost, whose transaction went down with it.
     */
    public function inTransaction(): bool
    {
        return $this->openTransaction;
    }

    /**
     * Forgets the transaction state the proxy recorded: when the pool hands the connection out, or after it rolled the
     * transaction back on the PDO object.
     */
    public function reset(): void
    {
        $this->openTransaction = false;
    }

    /**
     * The same as inTransaction(), which the statements of the proxy call.
     *
     * @internal
     */
    public function hasOpenTransaction(): bool
    {
        return $this->openTransaction;
    }

    /**
     * Records the transaction state PDO reports now. Called by a statement of the proxy after a call that reached the
     * server and could start or end a transaction, e.g. prepare('BEGIN')->execute().
     *
     * @internal
     */
    public function recordTransactionState(): void
    {
        if (!$this->lost) {
            $this->openTransaction = $this->__object->inTransaction();
        }
    }

    /**
     * Whether the connection was lost and not replaced yet; the next call reconnects first.
     *
     * @internal
     */
    public function isLost(): bool
    {
        return $this->lost;
    }

    /**
     * Records that the connection was lost inside a transaction, which went down with it: the next call reconnects
     * first. Called by the proxy, and by a statement of the connection that reports a lost connection.
     *
     * @internal
     */
    public function markAsLost(): void
    {
        $this->lost            = true;
        $this->openTransaction = false;
    }

    /**
     * @param array{0?: string, 1?: int|string|null, 2?: string|null}|array $info PDO::errorInfo()
     */
    private static function errorInfoIsLostConnection(array $info): bool
    {
        return DetectsLostConnections::causedByErrorInfo($info);
    }
}
