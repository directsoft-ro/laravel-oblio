<?php

declare(strict_types=1);

namespace Oblio\Oblio\Transport;

use Override;

/**
 * Sends nothing and answers every request with an empty success envelope.
 */
class NullTransport implements Transport
{
    #[Override]
    public function authorize(array $credentials): array
    {
        return [
            'access_token' => 'null-token',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
            'scope' => '',
            'request_time' => time(),
        ];
    }

    #[Override]
    public function send(string $method, string $path, array $payload, bool $asJson, ?string $token): array
    {
        return ['status' => 200, 'statusMessage' => '', 'data' => []];
    }

    #[Override]
    public function download(string $path, array $query, ?string $token): string
    {
        return '';
    }
}
