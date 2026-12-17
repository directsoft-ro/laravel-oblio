<?php

declare(strict_types=1);

namespace Oblio\Oblio\Auth;

use Closure;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Oblio\Oblio\Data\Responses\AccessToken;
use Override;

/**
 * Keeps tokens in the Laravel cache until shortly before they expire.
 */
class CacheTokenStore implements LocksTokens, TokenStore
{
    public function __construct(
        protected Factory $cache,
        protected ?string $store = null,
        protected int $leeway = 60,
        protected int $lockSeconds = 10,
    ) {
        //
    }

    #[Override]
    public function get(string $key): ?AccessToken
    {
        $data = $this->repository()->get($key);

        return is_array($data) ? AccessToken::fromArray($data) : null;
    }

    #[Override]
    public function put(string $key, AccessToken $token): void
    {
        $ttl = $token->expiresAt() - time() - $this->leeway;

        if ($ttl > 0) {
            // The typed fields win over the raw payload, so a request_time filled in
            // when the response lacked one is kept and the token does not look fresh on every read.
            $this->repository()->put($key, [...$token->raw, ...$token->toArray()], $ttl);
        }
    }

    #[Override]
    public function forget(string $key): void
    {
        $this->repository()->forget($key);
    }

    /**
     * Uses a cache lock when the cache store supports locks; otherwise runs the callback directly.
     * The lock is held, and waited for, as long as a token request can take, so it cannot expire
     * while the token is requested and other processes do not give up and request their own.
     */
    #[Override]
    public function withLock(string $key, Closure $callback): mixed
    {
        $store = $this->repository()->getStore();

        if (! $store instanceof LockProvider) {
            return $callback();
        }

        try {
            return $store->lock($key.':lock', $this->lockSeconds)->block($this->lockSeconds, $callback);
        } catch (LockTimeoutException) {
            return $callback();
        }
    }

    protected function repository(): Repository
    {
        return $this->cache->store($this->store);
    }
}
