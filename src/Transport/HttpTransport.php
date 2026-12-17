<?php

declare(strict_types=1);

namespace Oblio\Oblio\Transport;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Oblio\Oblio\Exceptions\OblioBaseUriMissingException;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Exceptions\OblioTokenMissingException;
use Override;
use Throwable;

/**
 * Sends requests to the Oblio REST API with Laravel's HTTP client.
 *
 * GET requests send the payload as a query string, POST requests as JSON
 * (or form data when $asJson is false). PUT/DELETE requests follow $asJson too:
 * documents are edited with JSON, cancel/restore/delete/collect use form data.
 */
class HttpTransport implements Transport
{
    public function __construct(
        protected Factory $http,
        protected Repository $config,
    ) {
        //
    }

    #[Override]
    public function authorize(array $credentials): array
    {
        $response = $this->attempt(fn (): Response => $this->http()->asForm()->post('authorize/token', $credentials));

        return $this->decode($response, envelope: false);
    }

    #[Override]
    public function send(string $method, string $path, array $payload, bool $asJson, ?string $token): array
    {
        $request = $this->withToken($token, $this->shouldRetry($method, $path, $payload));

        $response = $this->attempt(fn (): Response => match ($method) {
            'GET' => $request->get($path, $payload),
            'POST' => $asJson ? $request->asJson()->post($path, $payload) : $request->asForm()->post($path, $payload),
            default => $asJson
                ? $request->asJson()->send($method, $path, ['json' => $payload])
                : $request->asForm()->send($method, $path, ['form_params' => $payload]),
        });

        return $this->decode($response);
    }

    #[Override]
    public function download(string $path, array $query, ?string $token): string
    {
        $response = $this->attempt(fn (): Response => $this->withToken($token)->get($path, $query));

        if ($response->failed()) {
            throw OblioException::fromResponse($response);
        }

        if (str_contains((string) $response->header('Content-Type'), 'json')) {
            $this->decode($response);
        }

        return $response->body();
    }

    /**
     * Only requests that can be repeated safely are retried: reads, edits,
     * cancel/restore, and any request Oblio de-duplicates by idempotencyKey.
     * A timed-out collect or delete may already have been applied, so repeating
     * it could record a payment twice or report a successful delete as failed.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function shouldRetry(string $method, string $path, array $payload): bool
    {
        if (isset($payload['idempotencyKey'])) {
            return true;
        }

        return $method === 'GET' || ($method === 'PUT' && ! str_ends_with($path, '/collect'));
    }

    /**
     * @param  callable(): Response  $callback
     */
    protected function attempt(callable $callback): Response
    {
        try {
            return $callback();
        } catch (ConnectionException $exception) {
            throw OblioException::fromConnectionException($exception);
        }
    }

    protected function http(bool $retry = true): PendingRequest
    {
        $baseUri = $this->config->get('oblio.base_uri');
        $timeout = $this->config->get('oblio.timeout');
        $userAgent = $this->config->get('oblio.http_user_agent');

        if (! is_string($baseUri) || $baseUri === '') {
            throw new OblioBaseUriMissingException(
                'The Oblio base URI is missing. Set OBLIO_BASE_URI or oblio.base_uri.',
            );
        }

        $request = $this->http->baseUrl(rtrim($baseUri, '/').'/')
            ->acceptJson()
            ->timeout(is_numeric($timeout) ? (int) $timeout : 30);

        if (is_string($userAgent) && $userAgent !== '') {
            $request->withUserAgent($userAgent);
        }

        $times = $this->config->get('oblio.retry.times');
        $sleep = $this->config->get('oblio.retry.sleep_ms');

        if ($retry && is_numeric($times) && (int) $times > 1) {
            $request->retry(
                (int) $times,
                is_numeric($sleep) ? (int) $sleep : 1000,
                fn (Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->status() === 429),
                throw: false,
            );
        }

        return $request;
    }

    protected function withToken(?string $token, bool $retry = true): PendingRequest
    {
        if ($token === null || $token === '') {
            throw new OblioTokenMissingException(
                'Bearer token is missing. Set OBLIO_CLIENT_ID and OBLIO_CLIENT_SECRET, '
                .'or use Oblio::withCredentials() or Oblio::withToken().',
            );
        }

        return $this->http($retry)->withToken($token);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decode(Response $response, bool $envelope = true): array
    {
        if ($response->failed()) {
            throw OblioException::fromResponse($response);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($envelope && isset($json['status']) && is_numeric($json['status']) && (int) $json['status'] !== 200) {
            throw OblioException::fromResponse($response);
        }

        return $json;
    }
}
