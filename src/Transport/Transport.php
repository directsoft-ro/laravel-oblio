<?php

declare(strict_types=1);

namespace Oblio\Oblio\Transport;

/**
 * Moves requests to (or away from) the Oblio API. Drivers build the
 * payloads; a transport decides how, or whether, they are sent.
 */
interface Transport
{
    /**
     * Request an access token. Credentials are already validated by the driver.
     *
     * @param  array{client_id: mixed, client_secret: mixed}  $credentials
     * @return array<string, mixed> the token response
     */
    public function authorize(array $credentials): array;

    /**
     * Send a request and return the decoded Oblio envelope (status, statusMessage, data).
     * GET sends the payload as a query string; other methods send JSON, or form data when $asJson is false.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function send(string $method, string $path, array $payload, bool $asJson, ?string $token): array;

    /**
     * Perform a GET request and return the raw body.
     *
     * @param  array<string, mixed>  $query
     */
    public function download(string $path, array $query, ?string $token): string;
}
