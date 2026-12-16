<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Oblio\Oblio\Drivers\OblioDriver;
use Oblio\Oblio\Oblio;
use Oblio\Oblio\Transport\HttpTransport;
use Oblio\Oblio\Transport\LogTransport;
use Oblio\Oblio\Transport\NullTransport;

it('resolves the singleton', function () {
    expect(app(Oblio::class))->toBeInstanceOf(Oblio::class)
        ->and(app(Oblio::class))->toBe(app(Oblio::class));
});

it('merges the package config', function () {
    expect(config('oblio.base_uri'))->toBe('https://www.oblio.eu/api');
});

it('resolves each driver with its transport', function (string $name, string $transport) {
    $driver = app(Oblio::class)->driver($name);

    expect($driver)->toBeInstanceOf(OblioDriver::class)
        ->and($driver->transport())->toBeInstanceOf($transport);
})->with([
    ['oblio', HttpTransport::class],
    ['log', LogTransport::class],
    ['null', NullTransport::class],
]);

it('falls back to the null driver', function () {
    config(['oblio.driver' => null]);

    expect(app(Oblio::class)->driver()->transport())->toBeInstanceOf(NullTransport::class);
});

it('builds the webhook verification response', function () {
    $request = Request::create('/hook', 'POST', server: ['HTTP_X_OBLIO_REQUEST_ID' => 'req-1']);

    expect(app(Oblio::class)->webhookVerificationResponse($request))->toBe(base64_encode('req-1'));
});
