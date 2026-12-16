<?php

declare(strict_types=1);

namespace Oblio\Oblio\Auth;

use Closure;

/**
 * Implemented by token stores that can serialize token requests across
 * processes, so concurrent workers do not all request a new token at once.
 */
interface LocksTokens
{
    /**
     * Run the callback while holding a lock for the key.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function withLock(string $key, Closure $callback): mixed;
}
