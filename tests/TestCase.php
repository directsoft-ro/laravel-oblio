<?php

declare(strict_types=1);

namespace Oblio\Oblio\Tests;

use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\OblioServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            OblioServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('oblio.retry.sleep_ms', 0);
    }

    /**
     * Configure an account whose token is already cached, so no
     * authorize/token request is made.
     */
    protected function withCachedToken(string $token = 'token'): void
    {
        config(['oblio.client_id' => 'test@example.com', 'oblio.client_secret' => 'secret']);

        $this->app->make(TokenStore::class)->put(
            TokenProvider::key('test@example.com'),
            new AccessToken($token, 3600, 'Bearer', '', time()),
        );
    }

    /**
     * Fake the Oblio API, including the token endpoint.
     *
     * @param  array<string, mixed>  $responses
     */
    protected function fakeOblioWithToken(array $responses): void
    {
        Http::fake([
            'www.oblio.eu/api/authorize/token' => Http::response([
                'access_token' => 't',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
                'scope' => '',
                'request_time' => 1,
            ]),
            ...$responses,
        ]);
    }
}
