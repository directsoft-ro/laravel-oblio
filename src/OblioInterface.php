<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Http\Request;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Drivers\OblioDriverInterface;

/**
 * The injectable equivalent of the Oblio facade. API calls go to the default driver.
 */
interface OblioInterface extends OblioApiInterface
{
    public function driver(?string $name = null): OblioDriverInterface;

    /**
     * A new driver instance that uses the given token. The shared instance is never changed.
     */
    public function withToken(string|AccessToken $token, ?string $driver = null): OblioDriverInterface;

    /**
     * A new driver instance for another Oblio account. Its tokens are requested,
     * cached (per client id) and refreshed automatically.
     */
    public function withCredentials(
        string $clientId,
        string $clientSecret,
        ?string $driver = null,
    ): OblioDriverInterface;

    /**
     * A copy of the default driver that requests, caches and refreshes its tokens with the given provider.
     */
    public function withTokenProvider(?TokenProvider $tokenProvider): OblioDriverInterface;

    /**
     * Forget the cached token of a client id (the configured one by default).
     */
    public function forgetToken(?string $clientId = null): void;

    /**
     * The body Oblio expects when verifying a webhook endpoint.
     */
    public function webhookVerificationResponse(Request $request): string;
}
