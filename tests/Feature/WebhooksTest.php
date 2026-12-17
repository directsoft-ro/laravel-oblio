<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Enums\WebhookTopic;
use Oblio\Oblio\Facades\Oblio;

$webhook = ['id' => 7, 'cif' => 'RO123', 'topic' => 'Invoice/Update', 'endpoint' => 'https://app.test/hook'];

beforeEach(function () {
    config(['oblio.cif' => 'RO123', 'oblio.client_id' => 'me@example.com', 'oblio.client_secret' => 'secret']);
});

it('creates, lists and deletes webhooks', function () use ($webhook) {
    $this->withCachedToken();
    Http::fake([
        'www.oblio.eu/api/webhooks/7' => Http::response([
            'status' => 200,
            'statusMessage' => 'Success',
            'data' => $webhook,
        ]),
        'www.oblio.eu/api/webhooks' => Http::sequence()
            ->push(['status' => 200, 'statusMessage' => 'Success', 'data' => $webhook])
            ->push(['status' => 200, 'statusMessage' => 'Success', 'data' => [$webhook]]),
    ]);

    expect(Oblio::createWebhook(WebhookTopic::InvoiceUpdate, 'https://app.test/hook', 'key')->id)->toBe(7)
        ->and(Oblio::webhooks()->first()?->topic)->toBe('Invoice/Update')
        ->and(Oblio::deleteWebhook(7)->endpoint)->toBe('https://app.test/hook');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->isJson()
        && $request['topic'] === 'Invoice/Update'
        && $request['api_key'] === 'key'
        && $request['cif'] === 'RO123');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'https://www.oblio.eu/api/webhooks/7');
});

it('filters webhooks by topic and cif', function () use ($webhook) {
    $this->withCachedToken();
    Http::fake(['www.oblio.eu/api/webhooks*' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => [$webhook],
    ])]);

    expect(Oblio::webhooks(WebhookTopic::InvoiceUpdate, 'RO999'))->toHaveCount(1);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://www.oblio.eu/api/webhooks?topic=Invoice%2FUpdate&cif=RO999');
});

it('lists every webhook without filters, ignoring the default cif', function () use ($webhook) {
    $this->withCachedToken();
    Http::fake(['www.oblio.eu/api/webhooks*' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => [$webhook],
    ])]);

    Oblio::webhooks();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://www.oblio.eu/api/webhooks');
});

it('reads one webhook', function () use ($webhook) {
    $this->withCachedToken();
    Http::fake(['www.oblio.eu/api/webhooks/7' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => $webhook,
    ])]);

    $read = Oblio::webhook(7);

    expect($read->id)->toBe(7)->and($read->topic)->toBe('Invoice/Update');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://www.oblio.eu/api/webhooks/7');
});

it('lists webhooks from the console', function () use ($webhook) {
    $this->fakeOblioWithToken(['www.oblio.eu/api/webhooks' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => [$webhook],
    ])]);

    $this->artisan('oblio:webhooks')
        ->expectsOutputToContain('Listing oblio webhooks.')
        ->expectsTable(['ID', 'CIF', 'Topic', 'Endpoint'], [[7, 'RO123', 'Invoice/Update', 'https://app.test/hook']])
        ->assertSuccessful();
});

it('filters webhooks from the console by topic and cif', function () use ($webhook) {
    $this->fakeOblioWithToken(['www.oblio.eu/api/webhooks*' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => [$webhook],
    ])]);

    $this->artisan('oblio:webhooks', ['--topic' => 'Invoice/Update', '--cif' => 'RO999'])
        ->expectsTable(['ID', 'CIF', 'Topic', 'Endpoint'], [[7, 'RO123', 'Invoice/Update', 'https://app.test/hook']])
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://www.oblio.eu/api/webhooks?topic=Invoice%2FUpdate&cif=RO999');
});

it('rejects an unknown topic filter from the console without calling Oblio', function () {
    Http::fake();

    $this->artisan('oblio:webhooks', ['--topic' => 'Nope'])
        ->expectsOutputToContain('Unknown topic')
        ->assertFailed();

    Http::assertNothingSent();
});

it('creates a webhook from the console', function () use ($webhook) {
    $this->fakeOblioWithToken(['www.oblio.eu/api/webhooks' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => $webhook,
    ])]);

    $this->artisan('oblio:webhooks:create', ['topic' => 'Invoice/Update', 'endpoint' => 'https://app.test/hook'])
        ->expectsOutputToContain('Webhook #7 created')
        ->assertSuccessful();
});

it('rejects an unknown topic', function () {
    $this->artisan('oblio:webhooks:create', ['topic' => 'Nope', 'endpoint' => 'https://app.test/hook'])
        ->assertFailed();
});

it('deletes a webhook from the console', function () use ($webhook) {
    $this->fakeOblioWithToken(['www.oblio.eu/api/webhooks/7' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => $webhook,
    ])]);

    $this->artisan('oblio:webhooks:delete', ['id' => '7'])
        ->expectsOutputToContain('Webhook #7 deleted')
        ->assertSuccessful();
});
