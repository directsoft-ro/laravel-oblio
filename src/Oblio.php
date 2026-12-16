<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Http\Request;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Drivers\OblioDriverInterface;

/**
 * @mixin OblioDriverInterface
 */
class Oblio
{
    public function __construct(protected OblioManager $manager)
    {
        //
    }

    public function driver(?string $name = null): OblioDriverInterface
    {
        /** @var OblioDriverInterface */
        return $this->manager->driver($name);
    }

    /**
     * A new driver instance that uses the given token. The shared instance is
     * never changed, so it is safe in long-running processes and multi-tenant
     * applications.
     */
    public function withToken(string|AccessToken $token, ?string $driver = null): OblioDriverInterface
    {
        return $this->manager->fresh($driver)->withToken($token);
    }

    /**
     * A new driver instance for another Oblio account. Its tokens are requested,
     * cached (per client id) and refreshed automatically.
     */
    public function withCredentials(string $clientId, string $clientSecret, ?string $driver = null): OblioDriverInterface
    {
        $instance = $this->manager->fresh($driver);

        return $instance->withTokenProvider($this->manager->tokenProvider($instance, $clientId, $clientSecret));
    }

    /**
     * Forget the cached token of a client id (the configured one by default),
     * e.g. after the secret was changed.
     */
    public function forgetToken(?string $clientId = null): void
    {
        $this->manager->forgetToken($clientId);
    }

    /**
     * The body Oblio expects when verifying a webhook endpoint:
     * the base64 encoded value of the X-Oblio-Request-Id header.
     */
    public function webhookVerificationResponse(Request $request): string
    {
        return base64_encode((string) $request->header('X-Oblio-Request-Id', ''));
    }

    /**
     * @param  array<int, mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->driver()->{$method}(...$parameters);
    }
}
