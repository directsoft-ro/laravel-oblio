<?php

declare(strict_types=1);

namespace Oblio\Oblio\Drivers;

use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\OblioApiInterface;

interface OblioDriverInterface extends OblioApiInterface
{
    /**
     * A copy of this driver that sends the given token (the original is left unchanged).
     */
    public function withToken(string|AccessToken $token): static;

    /**
     * A copy of this driver that requests, caches and refreshes its tokens with the
     * given provider when no explicit token is set (the original is left unchanged).
     */
    public function withTokenProvider(?TokenProvider $tokenProvider): static;
}
