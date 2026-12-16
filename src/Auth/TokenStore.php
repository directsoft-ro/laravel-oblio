<?php

declare(strict_types=1);

namespace Oblio\Oblio\Auth;

use Oblio\Oblio\Data\Responses\AccessToken;

/**
 * Where automatically requested access tokens are kept between requests.
 * Bind your own implementation to store them elsewhere (e.g. per tenant in the database).
 */
interface TokenStore
{
    public function get(string $key): ?AccessToken;

    public function put(string $key, AccessToken $token): void;

    public function forget(string $key): void;
}
