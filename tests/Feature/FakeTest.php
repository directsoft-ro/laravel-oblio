<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Data\Requests\Client;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Facades\Oblio;
use PHPUnit\Framework\AssertionFailedError;

it('records requests and returns programmed responses', function () {
    Http::fake();
    $fake = Oblio::fake(['docs/invoice' => ['seriesName' => 'FCT', 'number' => '0001']]);

    $invoice = Oblio::createInvoice(new Invoice(cif: 'RO1', seriesName: 'FCT', client: new Client(name: 'X')));

    expect($invoice->number)->toBe('0001');

    $fake->assertDocumentCreated(DocumentType::Invoice, fn (array $payload): bool => $payload['seriesName'] === 'FCT');
    $fake->assertSent('docs/*');
    $fake->assertNotSent('webhooks');
    Http::assertNothingSent();
});

it('supports downloads and wildcard responses', function () {
    $fake = Oblio::fake()->respondWith('docs/einvoice', 'ZIP')->respondWith('nomenclature/*', [['name' => 'x']]);

    expect(Oblio::downloadEinvoice('FCT', 1))->toBe('ZIP')
        ->and(Oblio::series('RO1')->first()?->name)->toBe('x')
        ->and($fake->recorded('nomenclature/*'))->toHaveCount(1);
});

it('asserts nothing was sent', function () {
    Oblio::fake()->assertNothingSent();
});

it('fails when an expected request was not sent', function () {
    Oblio::fake()->assertSent('docs/invoice');
})->throws(AssertionFailedError::class);
