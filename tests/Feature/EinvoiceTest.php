<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Enums\EinvoiceStatus;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Facades\Oblio;

beforeEach(function () {
    config(['oblio.cif' => 'RO123']);
    $this->withCachedToken();
});

it('sends an invoice to spv', function () {
    Http::fake(['*' => Http::response([
        'status' => 200,
        'statusMessage' => 'Success',
        'data' => ['text' => 'Trimisa', 'sent' => true, 'code' => 1],
    ])]);

    $status = Oblio::sendEinvoice('FCT', 8);

    expect($status->status())->toBe(EinvoiceStatus::Sent)
        ->and($status->isSent())->toBeTrue()
        ->and($status->text)->toBe('Trimisa');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://www.oblio.eu/api/docs/einvoice'
        && $request->isForm());
});

it('downloads the spv archive', function () {
    Http::fake(['*' => Http::response('ZIPDATA')]);

    expect(Oblio::downloadEinvoice('FCT', 8))->toBe('ZIPDATA');
});

it('throws when the download fails', function () {
    Http::fake(['*' => Http::response(['statusMessage' => 'Not found'], 400)]);

    Oblio::downloadEinvoice('FCT', 8);
})->throws(OblioException::class, 'Not found');
