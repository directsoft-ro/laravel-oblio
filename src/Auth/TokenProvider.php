<?php

declare(strict_types=1);

namespace Oblio\Oblio\Auth;

use Closure;
use Oblio\Oblio\Data\Responses\AccessToken;

/**
 * Hands out a valid access token for one set of credentials: from the store
 * when possible, otherwise by requesting (and storing) a new one.
 */
class TokenProvider
{
    /**
     * @param  Closure(): AccessToken  $authorize  requests a new token
     */
    public function __construct(
        protected TokenStore $store,
        protected string $key,
        protected Closure $authorize,
        protected int $leeway = 60,
    ) {
        //
    }

    /**
     * The store key for a client id. The e-mail is hashed so it never appears in the cache.
     */
    public static function key(string $clientId): string
    {
        return 'oblio.token.'.hash('sha256', mb_strtolower(trim($clientId)));
    }

    public function token(): string
    {
        return $this->cached() ?? $this->locked(fn (): string => $this->cached() ?? $this->request());
    }

    /**
     * Replace a token the API rejected (401). When another process already stored
     * a different valid token, that one is used instead of requesting a new one.
     */
    public function refresh(string $rejected): string
    {
        return $this->locked(function () use ($rejected): string {
            $cached = $this->cached();

            if ($cached !== null && ! hash_equals($rejected, $cached)) {
                return $cached;
            }

            $this->store->forget($this->key);

            return $this->request();
        });
    }

    public function forget(): void
    {
        $this->store->forget($this->key);
    }

    /**
     * The stored token, unless it is missing or about to expire.
     *
     * @phpstan-impure
     */
    protected function cached(): ?string
    {
        $cached = $this->store->get($this->key);

        return $cached instanceof AccessToken && ! $cached->isExpired($this->leeway) ? $cached->access_token : null;
    }

    /**
     * @param  Closure(): string  $callback
     */
    protected function locked(Closure $callback): string
    {
        return $this->store instanceof LocksTokens
            ? $this->store->withLock($this->key, $callback)
            : $callback();
    }

    protected function request(): string
    {
        $token = ($this->authorize)();

        $this->store->put($this->key, $token);

        return $token->access_token;
    }
}
