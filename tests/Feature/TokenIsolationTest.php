<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Exceptions\OblioEmptyTokenException;
use Oblio\Oblio\Exceptions\OblioThrowable;
use Oblio\Oblio\Facades\Oblio;

it('creates isolated drivers with withToken', function () {
    config(['oblio.cif' => 'RO1', 'oblio.client_id' => null, 'oblio.client_secret' => null]);
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => []])]);

    $tenant = Oblio::withToken('tenant');
    $tenant->series();

    expect($tenant)->not->toBe(Oblio::driver())
        ->and(Oblio::withToken('other'))->not->toBe($tenant)
        ->and(fn () => Oblio::series())->toThrow(UnexpectedValueException::class, 'Bearer token is missing');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer tenant'));
});

it('returns a copy from the driver withToken', function () {
    $shared = Oblio::driver();

    expect($shared->withToken('x'))->not->toBe($shared);
});

it('accepts an access token object', function () {
    config(['oblio.cif' => 'RO1']);
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => []])]);

    Oblio::withToken(new AccessToken('abc', 3600, 'Bearer', '', time()))->series();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer abc'));
});

it('forgets the shared driver between queued jobs', function () {
    $before = Oblio::driver();

    Event::dispatch(new Looping('database', 'default'));

    expect(Oblio::driver())->not->toBe($before);
});

it('reports token expiry', function () {
    $token = new AccessToken('t', 3600, 'Bearer', '', 1000);

    expect($token->isExpired(now: 1000))->toBeFalse()
        ->and($token->isExpired(now: 4550))->toBeTrue()
        ->and($token->isExpired(leeway: 0, now: 4500))->toBeFalse();
});

it('lets every package exception be caught as OblioThrowable', function () {
    config(['oblio.cif' => null]);

    // try/catch instead of toThrow(): older Pest versions do not accept interfaces there.
    try {
        Oblio::withToken('t')->series();
    } catch (Throwable $e) {
    }

    expect($e ?? null)->toBeInstanceOf(OblioThrowable::class);
});

it('rejects an empty token', function (string $token) {
    expect(fn () => Oblio::withToken($token))->toThrow(OblioEmptyTokenException::class, 'must not be empty');
})->with(['', '   ']);

it('keeps the empty token exception catchable as an invalid argument', function () {
    expect(new OblioEmptyTokenException)
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->toBeInstanceOf(OblioThrowable::class);
});
