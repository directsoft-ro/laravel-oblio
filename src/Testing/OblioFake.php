<?php

declare(strict_types=1);

namespace Oblio\Oblio\Testing;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Oblio\Oblio\Drivers\OblioDriver;
use Oblio\Oblio\Enums\DocumentType;
use PHPUnit\Framework\Assert as PHPUnit;

/**
 * In-memory driver for testing applications that use the package.
 * Created by Oblio::fake().
 */
class OblioFake extends OblioDriver
{
    protected FakeTransport $fake;

    /**
     * Responses keyed by path pattern: data, or the raw body for downloads.
     *
     * @param  array<string, array<array-key, mixed>|string>  $responses
     */
    public function __construct(Repository $config, array $responses = [])
    {
        $this->fake = new FakeTransport($responses);

        parent::__construct($this->fake, $config, requireCif: false);
    }

    /**
     * Program the data returned for a path. Supports * wildcards, e.g. "docs/*".
     *
     * @param  array<array-key, mixed>|string  $data
     */
    public function respondWith(string $path, array|string $data): static
    {
        $this->fake->respondWith($path, $data);

        return $this;
    }

    /**
     * @return array<int, array{method: string, path: string, payload: array<string, mixed>}>
     */
    public function recorded(?string $path = null): array
    {
        return $this->fake->recorded($path);
    }

    /**
     * @param  (Closure(array<string, mixed>, string): bool)|null  $callback  receives payload and method
     */
    public function assertSent(string $path, ?Closure $callback = null): void
    {
        PHPUnit::assertTrue(
            $this->matching($path, $callback) !== [],
            "An expected Oblio request to [{$path}] was not sent.",
        );
    }

    /**
     * @param  (Closure(array<string, mixed>, string): bool)|null  $callback
     */
    public function assertNotSent(string $path, ?Closure $callback = null): void
    {
        PHPUnit::assertSame(
            [],
            $this->matching($path, $callback),
            "An unexpected Oblio request to [{$path}] was sent.",
        );
    }

    /**
     * Assert a token was requested, optionally for the given client id.
     */
    public function assertAuthorized(?string $clientId = null): void
    {
        $this->assertSent(
            'authorize/token',
            fn (array $payload): bool => $clientId === null || ($payload['client_id'] ?? null) === $clientId,
        );
    }

    public function assertNothingSent(): void
    {
        PHPUnit::assertSame([], $this->fake->recorded(), 'Requests were sent to Oblio unexpectedly.');
    }

    /**
     * @param  (Closure(array<string, mixed>): bool)|null  $callback  receives the document payload
     */
    public function assertDocumentCreated(DocumentType $type, ?Closure $callback = null): void
    {
        $this->assertSent(
            'docs/'.$type->value,
            fn (array $payload, string $method): bool => $method === 'POST'
                && ($callback === null || $callback($payload)),
        );
    }

    /**
     * @param  (Closure(array<string, mixed>, string): bool)|null  $callback
     * @return array<int, array{method: string, path: string, payload: array<string, mixed>}>
     */
    protected function matching(string $path, ?Closure $callback): array
    {
        return array_values(array_filter(
            $this->fake->recorded($path),
            fn (array $call): bool => $callback === null || $callback($call['payload'], $call['method']),
        ));
    }
}
