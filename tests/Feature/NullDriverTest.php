<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Oblio;

it('does not send requests with the null driver', function () {
    Http::fake();

    $driver = app(Oblio::class)->driver('null');

    expect($driver->companies())->toBeEmpty()
        ->and($driver->getDocument(DocumentType::Invoice, 'FCT', 1)->seriesName)->toBe('')
        ->and($driver->downloadEinvoice('FCT', 1))->toBe('');

    Http::assertNothingSent();
});

it('logs requests with the log driver', function () {
    Http::fake();
    Log::spy();

    app(Oblio::class)->driver('log')->series('RO1');

    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context): bool => $message === '[oblio] GET nomenclature/series'
            && $context === ['cif' => 'RO1'],
    );
    Http::assertNothingSent();
});

it('redacts personal data in logs', function () {
    Log::spy();

    $driver = app(Oblio::class)->driver('log');
    $driver->authorize('me@example.com', 'secret');
    $driver->createInvoice([
        'cif' => 'RO1',
        'client' => ['name' => 'Ion Pop', 'cif' => '1900101000000'],
        'products' => [['name' => 'X', 'price' => 1]],
        'mentions' => 'ok',
    ]);
    $driver->createWebhook('stock', 'https://app.test', 'key', 'RO1');

    Log::shouldHaveReceived('info')->with('[oblio] POST authorize/token');
    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context = []): bool => $message === '[oblio] POST docs/invoice'
            && $context['client'] === ['name' => '[redacted]', 'cif' => '[redacted]']
            && $context['products'] === [['name' => 'X', 'price' => 1]]
            && $context['mentions'] === 'ok',
    );
    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context = []): bool => $message === '[oblio] POST webhooks'
            && $context['api_key'] === '[redacted]',
    );
});

it('redacts the keys listed in the config instead of the defaults', function () {
    Log::spy();
    config(['oblio.log.redact' => ['mentions']]);

    $driver = app(Oblio::class)->driver('log');
    $driver->createInvoice([
        'cif' => 'RO1',
        'client' => ['name' => 'Ion Pop'],
        'products' => [['name' => 'X', 'price' => 1]],
        'mentions' => 'secret note',
    ]);
    $driver->createWebhook('stock', 'https://app.test', 'key', 'RO1');

    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context = []): bool => $message === '[oblio] POST docs/invoice'
            && $context['mentions'] === '[redacted]'
            && $context['client'] === ['name' => '[redacted]'],
    );
    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context = []): bool => $message === '[oblio] POST webhooks'
            && $context['api_key'] === 'key',
    );
});

it('logs groups unredacted when the config lists none', function () {
    Log::spy();
    config(['oblio.log.redact_groups' => []]);

    app(Oblio::class)->driver('log')->createInvoice([
        'cif' => 'RO1',
        'client' => ['name' => 'Ion Pop', 'email' => 'ion@example.com'],
        'products' => [['name' => 'X', 'price' => 1]],
    ]);

    Log::shouldHaveReceived('info')->withArgs(
        fn (string $message, array $context = []): bool => $message === '[oblio] POST docs/invoice'
            && $context['client'] === ['name' => 'Ion Pop', 'email' => '[redacted]'],
    );
});
