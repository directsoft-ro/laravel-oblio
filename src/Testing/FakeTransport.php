<?php

declare(strict_types=1);

namespace Oblio\Oblio\Testing;

use Illuminate\Support\Str;
use Oblio\Oblio\Transport\NullTransport;
use Override;

/**
 * Records requests in memory and answers with programmed responses.
 */
class FakeTransport extends NullTransport
{
    /** @var array<int, array{method: string, path: string, payload: array<string, mixed>}> */
    protected array $recorded = [];

    /**
     * Responses keyed by path pattern: data, or the raw body for downloads.
     *
     * @param  array<string, array<array-key, mixed>|string>  $responses
     */
    public function __construct(protected array $responses = [])
    {
        //
    }

    /**
     * @param  array<array-key, mixed>|string  $data
     */
    public function respondWith(string $path, array|string $data): void
    {
        $this->responses[$path] = $data;
    }

    /**
     * @return array<int, array{method: string, path: string, payload: array<string, mixed>}>
     */
    public function recorded(?string $path = null): array
    {
        return array_values(array_filter(
            $this->recorded,
            fn (array $call): bool => $path === null || Str::is($path, $call['path']),
        ));
    }

    /**
     * Records the token request (the secret is never recorded) and returns a programmed
     * "authorize/token" response, or a fake token valid for an hour.
     */
    #[Override]
    public function authorize(array $credentials): array
    {
        $this->recorded[] = [
            'method' => 'POST',
            'path' => 'authorize/token',
            'payload' => ['client_id' => $credentials['client_id']],
        ];

        $data = $this->responseFor('authorize/token');

        return is_array($data) && $data !== [] ? $data : [
            'access_token' => 'fake-token',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
            'scope' => '',
            'request_time' => time(),
        ];
    }

    #[Override]
    public function send(string $method, string $path, array $payload, bool $asJson, ?string $token): array
    {
        $this->recorded[] = ['method' => $method, 'path' => $path, 'payload' => $payload];

        $data = $this->responseFor($path);

        return ['status' => 200, 'statusMessage' => '', 'data' => is_array($data) ? $data : []];
    }

    #[Override]
    public function download(string $path, array $query, ?string $token): string
    {
        $this->recorded[] = ['method' => 'GET', 'path' => $path, 'payload' => $query];

        $data = $this->responseFor($path);

        return is_string($data) ? $data : '';
    }

    /**
     * The response for a path: an exact pattern wins, then the most specific
     * wildcard (the one with the most literal characters), whatever the order
     * they were programmed in. Equally specific wildcards keep their order.
     *
     * @return array<array-key, mixed>|string|null
     */
    protected function responseFor(string $path): array|string|null
    {
        if (array_key_exists($path, $this->responses)) {
            return $this->responses[$path];
        }

        $match = null;
        $specificity = -1;

        foreach ($this->responses as $pattern => $data) {
            $literal = strlen(str_replace('*', '', (string) $pattern));

            if ($literal > $specificity && Str::is((string) $pattern, $path)) {
                $match = $data;
                $specificity = $literal;
            }
        }

        return $match;
    }
}
