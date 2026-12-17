<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Exceptions\OblioBaseUriMissingException;
use Oblio\Oblio\Exceptions\OblioClientIdMissingException;
use Oblio\Oblio\Exceptions\OblioClientSecretMissingException;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Exceptions\OblioInvalidClientIdException;
use Oblio\Oblio\Exceptions\OblioThrowable;
use Oblio\Oblio\Exceptions\OblioTokenMissingException;
use Oblio\Oblio\Facades\Oblio;

it('requests a token with form encoded credentials', function () {
    Http::fake(['www.oblio.eu/api/authorize/token' => Http::response([
        'access_token' => 'token-123',
        'expires_in' => '3600',
        'token_type' => 'Bearer',
        'scope' => '',
        'request_time' => '1540471129',
    ])]);

    $token = Oblio::authorize('me@example.com', 'secret');

    expect($token->access_token)->toBe('token-123')
        ->and($token->expires_in)->toBe(3600)
        ->and($token->request_time)->toBe(1540471129)
        ->and($token->expiresAt())->toBe(1540474729);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://www.oblio.eu/api/authorize/token'
        && $request->isForm()
        && $request['client_id'] === 'me@example.com'
        && $request['client_secret'] === 'secret');
});

it('uses the configured credentials', function () {
    config(['oblio.client_id' => 'cfg@example.com', 'oblio.client_secret' => 'cfg']);
    Http::fake(['*' => Http::response([
        'access_token' => 't',
        'expires_in' => 3600,
        'token_type' => 'Bearer',
        'scope' => '',
        'request_time' => 1,
    ])]);

    Oblio::authorize();

    Http::assertSent(fn (Request $request): bool => $request['client_id'] === 'cfg@example.com');
});

it('rejects an invalid client id', function () {
    Oblio::authorize('not-an-email', 'secret');
})->throws(UnexpectedValueException::class);

it('throws an oblio exception on failed requests', function () {
    Http::fake(['*' => Http::response(['status' => 401, 'statusMessage' => 'Invalid credentials'], 401)]);

    Oblio::authorize('me@example.com', 'wrong');
})->throws(OblioException::class, 'Invalid credentials');

it('requires a bearer token for api calls', function () {
    config(['oblio.client_id' => null, 'oblio.client_secret' => null]);

    Oblio::companies();
})->throws(UnexpectedValueException::class, 'Bearer token is missing');

it('validates credentials the same way on every driver', function (string $driver) {
    app(\Oblio\Oblio\Oblio::class)->driver($driver)->authorize('not-an-email', 'secret');
})->with(['oblio', 'log', 'null'])->throws(UnexpectedValueException::class);

it('throws a dedicated exception when the client id is missing', function (string $driver) {
    config(['oblio.client_id' => null]);

    app(\Oblio\Oblio\Oblio::class)->driver($driver)->authorize(null, 'secret');
})->with(['oblio', 'log', 'null'])->throws(OblioClientIdMissingException::class, 'The client id is missing');

it('throws a dedicated exception when the client secret is missing', function (string $driver, ?string $secret) {
    config(['oblio.client_secret' => null]);

    app(\Oblio\Oblio\Oblio::class)->driver($driver)->authorize('me@example.com', $secret);
})
    ->with(['oblio', 'log', 'null'])
    ->with([null, ''])
    ->throws(OblioClientSecretMissingException::class, 'The client secret is missing');

it('keeps the missing credential exceptions catchable as before', function () {
    expect(new OblioClientIdMissingException)
        ->toBeInstanceOf(UnexpectedValueException::class)
        ->toBeInstanceOf(OblioThrowable::class)
        ->and(new OblioClientSecretMissingException)
        ->toBeInstanceOf(UnexpectedValueException::class)
        ->toBeInstanceOf(OblioThrowable::class);
});

it('does not treat an invalid client id as missing', function () {
    expect(fn () => Oblio::authorize('not-an-email', 'secret'))
        ->toThrow(UnexpectedValueException::class, 'valid email')
        ->and(fn () => Oblio::authorize('not-an-email', 'secret'))
        ->not->toThrow(OblioClientIdMissingException::class);
});

it('throws dedicated exceptions for configuration errors', function () {
    expect(fn () => Oblio::authorize('not-an-email', 'secret'))
        ->toThrow(OblioInvalidClientIdException::class, 'valid email');

    config(['oblio.client_id' => null, 'oblio.client_secret' => null]);
    expect(fn () => Oblio::companies())->toThrow(OblioTokenMissingException::class, 'Bearer token is missing');

    config(['oblio.base_uri' => '']);
    expect(fn () => Oblio::withToken('t')->companies())->toThrow(OblioBaseUriMissingException::class, 'base URI');
});

it('keeps the configuration exceptions catchable as UnexpectedValueException and OblioThrowable', function (
    string $exception,
) {
    expect(new $exception)->toBeInstanceOf(UnexpectedValueException::class)->toBeInstanceOf(OblioThrowable::class);
})->with([
    OblioTokenMissingException::class,
    OblioBaseUriMissingException::class,
    OblioInvalidClientIdException::class,
]);
