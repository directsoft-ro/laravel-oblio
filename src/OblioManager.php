<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Support\Manager;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Drivers\OblioDriver;
use Oblio\Oblio\Drivers\OblioDriverInterface;
use Oblio\Oblio\Transport\HttpTransport;
use Oblio\Oblio\Transport\LogTransport;
use Oblio\Oblio\Transport\NullTransport;
use Override;
use Psr\Log\LoggerInterface;

/**
 * @mixin OblioDriverInterface
 */
class OblioManager extends Manager
{
    #[Override]
    public function getDefaultDriver(): string
    {
        $driver = $this->config->get('oblio.driver');

        return is_string($driver) && $driver !== '' ? $driver : 'null';
    }

    /**
     * Create a new, uncached driver instance (not shared with other callers).
     */
    public function fresh(?string $driver = null): OblioDriverInterface
    {
        /** @var OblioDriverInterface */
        return $this->createDriver($driver ?? $this->getDefaultDriver());
    }

    /**
     * Sends nothing and returns empty responses.
     */
    public function createNullDriver(): OblioDriverInterface
    {
        return new OblioDriver(new NullTransport, $this->config, requireCif: false);
    }

    /**
     * Logs requests (personal data redacted) instead of sending them.
     */
    public function createLogDriver(): OblioDriverInterface
    {
        return new OblioDriver(
            new LogTransport(
                $this->container->make(LoggerInterface::class),
                $this->stringList('oblio.log.redact'),
                $this->stringList('oblio.log.redact_groups'),
            ),
            $this->config,
            requireCif: false,
        );
    }

    /**
     * The real API. With OBLIO_CLIENT_ID and OBLIO_CLIENT_SECRET set, tokens are
     * requested, cached and refreshed automatically.
     */
    public function createOblioDriver(): OblioDriverInterface
    {
        $driver = new OblioDriver($this->container->make(HttpTransport::class), $this->config);

        $clientId = $this->config->get('oblio.client_id');
        $clientSecret = $this->config->get('oblio.client_secret');

        if (is_string($clientId) && $clientId !== '' && is_string($clientSecret) && $clientSecret !== '') {
            return $driver->withTokenProvider($this->tokenProvider($driver, $clientId, $clientSecret));
        }

        return $driver;
    }

    /**
     * A token provider that authorizes the given driver with the given credentials.
     */
    public function tokenProvider(OblioDriverInterface $driver, string $clientId, string $clientSecret): TokenProvider
    {
        return new TokenProvider(
            $this->container->make(TokenStore::class),
            TokenProvider::key($clientId),
            fn (): AccessToken => $driver->authorize($clientId, $clientSecret),
            $this->leeway(),
        );
    }

    /**
     * Forget the cached token of a client id (the configured one by default).
     */
    public function forgetToken(?string $clientId = null): void
    {
        $clientId ??= $this->config->get('oblio.client_id');

        if (is_string($clientId) && $clientId !== '') {
            $this->container->make(TokenStore::class)->forget(TokenProvider::key($clientId));
        }
    }

    /**
     * How long a token request can take in the worst case: every attempt hits
     * the timeout, plus the pauses between attempts. Used for the token lock.
     */
    public function tokenLockSeconds(): int
    {
        $timeout = $this->config->get('oblio.timeout');
        $times = $this->config->get('oblio.retry.times');
        $sleep = $this->config->get('oblio.retry.sleep_ms');

        $timeout = is_numeric($timeout) ? (int) $timeout : 30;
        $times = is_numeric($times) ? max(1, (int) $times) : 1;
        $sleep = is_numeric($sleep) ? max(0, (int) $sleep) : 1000;

        return max(10, $timeout * $times + (int) ceil($sleep * ($times - 1) / 1000));
    }

    public function leeway(): int
    {
        $leeway = $this->config->get('oblio.token.leeway');

        return is_numeric($leeway) ? (int) $leeway : 60;
    }

    /**
     * The strings of a config list. A missing or malformed value gives an empty list.
     *
     * @return list<string>
     */
    protected function stringList(string $key): array
    {
        $value = $this->config->get($key);

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }
}
