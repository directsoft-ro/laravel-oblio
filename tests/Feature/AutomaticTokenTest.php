<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Oblio\Oblio\Auth\LocksTokens;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Facades\Oblio;
use Oblio\Oblio\OblioManager;

function tokenResponse(string $token = 'auto'): array
{
    return [
        'access_token' => $token,
        'expires_in' => 3600,
        'token_type' => 'Bearer',
        'scope' => '',
        'request_time' => time(),
    ];
}

function emptyEnvelope(): array
{
    return ['status' => 200, 'statusMessage' => 'Success', 'data' => []];
}

function tokenRequests(): int
{
    return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), 'authorize/token'))->count();
}

beforeEach(function () {
    config(['oblio.cif' => 'RO1', 'oblio.client_id' => 'me@example.com', 'oblio.client_secret' => 'secret']);
});

it('requests the token once and then reuses the cached one', function () {
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse()),
        '*' => Http::response(emptyEnvelope()),
    ]);

    Oblio::series();
    Oblio::vatRates();
    app(OblioManager::class)->forgetDrivers();
    Oblio::languages();

    expect(tokenRequests())->toBe(1);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'nomenclature/languages')
        && $request->hasHeader('Authorization', 'Bearer auto'));
});

it('renews an expired token', function () {
    Cache::put(TokenProvider::key('me@example.com'), [...tokenResponse('old'), 'request_time' => time() - 3590], 60);
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse('new')),
        '*' => Http::response(emptyEnvelope()),
    ]);

    Oblio::series();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer new'));
});

it('refreshes the token and retries once after a 401', function () {
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::sequence()
            ->push(tokenResponse('stale'))
            ->push(tokenResponse('fresh')),
        'www.oblio.eu/api/nomenclature/series*' => Http::sequence()
            ->push(['status' => 401, 'statusMessage' => 'Unauthorized'], 401)
            ->push(['status' => 200, 'statusMessage' => 'Success', 'data' => [['name' => 'FCT']]]),
    ]);

    expect(Oblio::series()->first()->name)->toBe('FCT')
        ->and(tokenRequests())->toBe(2);
});

it('gives up after a second 401', function () {
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse()),
        '*' => Http::response(['status' => 401, 'statusMessage' => 'Unauthorized'], 401),
    ]);

    expect(fn () => Oblio::series())->toThrow(OblioException::class);
    expect(tokenRequests())->toBe(2);
});

it('keeps a separate token per account with withCredentials', function () {
    Http::fake(function (Request $request) {
        if (str_ends_with($request->url(), 'authorize/token')) {
            return Http::response(tokenResponse('token-'.$request['client_id']));
        }

        return Http::response(emptyEnvelope());
    });

    Oblio::series();
    Oblio::withCredentials('other@example.com', 'secret2')->series();
    Oblio::withCredentials('other@example.com', 'secret2')->series();

    expect(tokenRequests())->toBe(2);
    Http::assertSent(
        fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer token-me@example.com'),
    );
    Http::assertSent(
        fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer token-other@example.com'),
    );
});

it('does not store the client id in plain text', function () {
    expect(TokenProvider::key('Me@Example.com'))->toBe(TokenProvider::key('me@example.com'))
        ->not->toContain('example');
});

it('prefers an explicit bearer token', function () {
    Http::fake(['*' => Http::response(emptyEnvelope())]);

    Oblio::withToken('manual')->series();

    expect(tokenRequests())->toBe(0);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer manual'));
});

it('still requires a token without configured credentials', function () {
    config(['oblio.client_id' => null, 'oblio.client_secret' => null]);

    Oblio::series();
})->throws(UnexpectedValueException::class, 'Bearer token is missing');

it('forgets the cached token', function () {
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse()),
        '*' => Http::response(emptyEnvelope()),
    ]);

    Oblio::series();
    Oblio::forgetToken();
    Oblio::series();

    expect(tokenRequests())->toBe(2);
});

it('lets fakes assert token requests', function () {
    $fake = Oblio::fake();

    expect(Oblio::authorize('tenant@example.com', 'secret')->access_token)->toBe('fake-token');

    $fake->assertAuthorized('tenant@example.com');
    $fake->assertSent('authorize/token', fn (array $payload): bool => ! array_key_exists('client_secret', $payload));
});

it('reuses a token another process stored after a 401 instead of requesting one', function () {
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse('stale')),
        'www.oblio.eu/api/nomenclature/series*' => function (Request $request) {
            if ($request->hasHeader('Authorization', 'Bearer stale')) {
                Cache::put(TokenProvider::key('me@example.com'), tokenResponse('other-process'), 600);

                return Http::response(['status' => 401, 'statusMessage' => 'Unauthorized'], 401);
            }

            return Http::response(emptyEnvelope());
        },
    ]);

    Oblio::series();

    expect(tokenRequests())->toBe(1);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer other-process'));
});

it('locks token requests through stores that implement LocksTokens', function () {
    $store = new class implements LocksTokens, TokenStore
    {
        public int $locks = 0;

        /** @var array<string, AccessToken> */
        public array $tokens = [];

        public function get(string $key): ?AccessToken
        {
            return $this->tokens[$key] ?? null;
        }

        public function put(string $key, AccessToken $token): void
        {
            $this->tokens[$key] = $token;
        }

        public function forget(string $key): void
        {
            unset($this->tokens[$key]);
        }

        public function withLock(string $key, Closure $callback): mixed
        {
            $this->locks++;

            return $callback();
        }
    };
    app()->instance(TokenStore::class, $store);
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(tokenResponse()),
        '*' => Http::response(emptyEnvelope()),
    ]);

    Oblio::series();
    Oblio::series();

    expect($store->locks)->toBe(1)
        ->and($store->tokens)->toHaveCount(1);
});

it('keeps the shared fake untouched when using withCredentials', function () {
    $fake = Oblio::fake();

    Oblio::withCredentials('tenant@example.com', 'secret')->series('RO2');
    Oblio::series('RO1');

    $fake->assertAuthorized('tenant@example.com');
    expect($fake->recorded('authorize/token'))->toHaveCount(1)
        ->and($fake->recorded('nomenclature/series'))->toHaveCount(2);
});

it('returns a copy from withTokenProvider', function () {
    $shared = Oblio::driver();

    expect($shared->withTokenProvider(null))->not->toBe($shared);
});

it('fakes every driver, not only the default one', function () {
    $fake = Oblio::fake();
    Http::fake();

    Oblio::driver('oblio')->series();
    Oblio::withCredentials('tenant@example.com', 'secret', driver: 'oblio')->series();

    Http::assertNothingSent();
    expect($fake->recorded('nomenclature/series'))->toHaveCount(2);
});

it('caches the token of the log driver instead of authorizing on every call', function () {
    Log::spy();

    $log = Oblio::withCredentials('tenant@example.com', 'secret', driver: 'log');
    $log->series();
    $log->series();

    Log::shouldHaveReceived('info')->with('[oblio] POST authorize/token')->once();
});

it('caches a token whose response has no request_time', function () {
    $response = tokenResponse();
    unset($response['request_time']);

    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response($response),
        '*' => Http::response(emptyEnvelope()),
    ]);

    Oblio::series();
    Oblio::series();
    Oblio::series();

    expect(tokenRequests())->toBe(1);
});

it('stores the request_time it filled in, so the cached token keeps its age', function () {
    $response = tokenResponse();
    unset($response['request_time']);
    $token = AccessToken::fromArray($response);
    $key = TokenProvider::key('me@example.com');

    app(TokenStore::class)->put($key, $token);

    expect(Cache::get($key))->toHaveKey('request_time', $token->request_time)
        ->and(app(TokenStore::class)->get($key)?->request_time)->toBe($token->request_time);
});

it('sizes the token lock to the longest token request', function (array $config, int $seconds) {
    config($config);

    expect(app(OblioManager::class)->tokenLockSeconds())->toBe($seconds);
})->with([
    'defaults' => [['oblio.timeout' => 30, 'oblio.retry.times' => 3, 'oblio.retry.sleep_ms' => 1000], 92],
    'no retries' => [['oblio.timeout' => 30, 'oblio.retry.times' => 1], 30],
    'short timeout keeps a minimum' => [['oblio.timeout' => 2, 'oblio.retry.times' => 1], 10],
    'invalid values' => [['oblio.timeout' => 'x', 'oblio.retry.times' => 'x', 'oblio.retry.sleep_ms' => 'x'], 30],
]);

it('holds the cache lock as long as a token request can take', function () {
    $store = new class extends ArrayStore
    {
        /** @var array<int, int> */
        public array $seconds = [];

        public function lock($name, $seconds = 0, $owner = null)
        {
            $this->seconds[] = $seconds;

            return parent::lock($name, $seconds, $owner);
        }
    };

    Cache::extend('spy', fn () => Cache::repository($store));
    config([
        'cache.stores.spy' => ['driver' => 'spy'],
        'oblio.token.cache_store' => 'spy',
        'oblio.timeout' => 20,
        'oblio.retry.times' => 2,
        'oblio.retry.sleep_ms' => 500,
    ]);

    app(TokenStore::class)->withLock('key', fn (): bool => true);

    expect($store->seconds)->toBe([41]);
});
