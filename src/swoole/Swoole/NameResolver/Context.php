<?php

declare(strict_types=1);

namespace Swoole\NameResolver;

/**
 * Instance of this class is only used as value of the second parameter of function \swoole_name_resolver_lookup().
 *
 * It carries the options of one lookup: the address family to resolve the name to (which is also used when the lookup
 * falls back to a regular DNS query), and whether the result may include a port. The options are set through the
 * constructor only; the class has no public properties, and its objects can't be cloned.
 *
 * Since Swoole 6.3.0, a Context also keeps track of the lookups made with it. When a name resolver answers a name with
 * a cluster of nodes, every further lookup of the same name with the same Context hands out the next node of that
 * cluster (the cluster object returned by the resolver is copied first, so the resolver's own object isn't used up).
 * Once all the nodes have been handed out, or after the resolver answered with a single address, further lookups of
 * that name with that Context return an empty string instead of asking the resolver again. Looking up a different name
 * (or with a different address family), removing the resolver, or calling the constructor again starts over. Before
 * Swoole 6.3.0, the resolver was asked again once a cluster ran out of nodes.
 *
 * @since 5.0.0
 * @not-serializable Objects of this class cannot be serialized.
 * @see \swoole_name_resolver_lookup()
 */
class Context
{
    /**
     * Constructor. Since Swoole 6.3.0, calling it again on an existing object resets the object, as if it was newly
     * created with the given options.
     *
     * @param int $family Address family to resolve names to: AF_INET for IPv4, or AF_INET6 for IPv6.
     * @param bool $withPort Whether the port of the node a name resolver picked is appended to the resolved address.
     *                       The result then looks like "IP:port" for IPv4, or (since Swoole 6.3.0) "IP@port" for IPv6;
     *                       before Swoole 6.3.0, ":" was used for IPv6 too.
     * @throws \ValueError Since Swoole 6.3.0, when $family is neither AF_INET nor AF_INET6.
     * @throws \Error Since Swoole 6.3.0, when it's called while a lookup using this object is still in progress
     *                (e.g., from within a name resolver).
     */
    public function __construct(int $family = AF_INET, bool $withPort = false)
    {
    }
}
