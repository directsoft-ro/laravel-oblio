<?php

declare(strict_types=1);

use Oblio\Oblio\Data\Responses\DocumentData;
use Oblio\Oblio\Data\Responses\EinvoiceStatusData;
use Oblio\Oblio\Data\Responses\InvoiceData;
use Oblio\Oblio\Data\Responses\ProductData;
use Oblio\Oblio\Data\Responses\StockData;
use Oblio\Oblio\Data\Responses\VatRateData;
use Oblio\Oblio\Enums\CollectType;
use Oblio\Oblio\Enums\EinvoiceStatus;
use Oblio\Oblio\Enums\ProductType;

it('converts loosely typed values', function () {
    $rate = VatRateData::fromArray(['name' => 'Normala', 'percent' => '19', 'default' => '1']);

    expect($rate->percent)->toBe(19.0)->and($rate->default)->toBeTrue();
});

it('maps goods with stock and services without stock', function () {
    $goods = ProductData::fromArray([
        'name' => 'Cafea', 'productType' => 'Marfa', 'price' => '25.50', 'vatIncluded' => true,
        'stock' => [['workStation' => 'Sediu', 'management' => 'Magazin', 'quantity' => '3', 'price' => '25.50']],
    ]);
    $service = ProductData::fromArray(['name' => 'Consultanta', 'productType' => 'Serviciu']);
    $unknown = ProductData::fromArray(['name' => 'X', 'productType' => 'Altceva']);

    expect($goods->productType)->toBe(ProductType::Goods)
        ->and($goods->price)->toBe(25.5)
        ->and($goods->stock)->toHaveCount(1)
        ->and($goods->stock->first())->toBeInstanceOf(StockData::class)
        ->and($goods->stock->first()?->quantity)->toBe(3.0)
        ->and($service->stock)->toBeEmpty()
        ->and($unknown->productType)->toBeNull();
});

it('maps listed invoices with client, status and collects', function () {
    $invoice = InvoiceData::fromArray([
        'id' => '12', 'seriesName' => 'FCT', 'number' => '0051', 'currency' => 'RON', 'total' => '119.00',
        'draft' => '0', 'canceled' => '0', 'einvoice' => 'https://oblio.test/xml', 'extra' => 'kept',
        'client' => ['clientId' => '5', 'name' => 'Client SRL', 'vatPayer' => '1'],
        'einvoiceStatus' => ['text' => 'Trimisa', 'sent' => true, 'code' => 1],
        'collects' => [['type' => 'Card', 'value' => '119', 'number' => '1'], ['type' => 'Necunoscut', 'value' => 0]],
    ]);

    expect($invoice->id)->toBe(12)
        ->and($invoice->total)->toBe(119.0)
        ->and($invoice->draft)->toBeFalse()
        ->and($invoice->einvoiceLink)->toBe('https://oblio.test/xml')
        ->and($invoice->client?->clientId)->toBe(5)
        ->and($invoice->client?->vatPayer)->toBeTrue()
        ->and($invoice->einvoiceStatus?->isSent())->toBeTrue()
        ->and($invoice->collects->first()?->type)->toBe(CollectType::Card)
        ->and($invoice->collects->last()?->type)->toBeNull()
        ->and($invoice->products)->toBeEmpty()
        ->and($invoice->raw['extra'])->toBe('kept');
});

it('exposes e-invoice status helpers', function (int $code, EinvoiceStatus $status) {
    $data = EinvoiceStatusData::fromArray(['code' => $code]);

    expect($data->status())->toBe($status)
        ->and($data->isProcessing())->toBe($status === EinvoiceStatus::Processing)
        ->and($data->hasErrors())->toBe($status === EinvoiceStatus::HasErrors);
})->with([
    [-1, EinvoiceStatus::NotSent],
    [0, EinvoiceStatus::Processing],
    [2, EinvoiceStatus::HasErrors],
    [99, EinvoiceStatus::NotSent],
]);

it('serializes recursively without raw', function () {
    $document = DocumentData::fromArray([
        'seriesName' => 'FCT',
        'number' => '1',
        'collects' => [['type' => 'Card', 'value' => 10]],
    ]);

    expect($document->toArray())->toBe([
        'seriesName' => 'FCT',
        'number' => '1',
        'link' => null,
        'documentType' => null,
        'collects' => [['issueDate' => null, 'type' => 'Card', 'number' => null, 'value' => 10.0]],
    ]);
});

it('returns an empty collection for non-list data', function () {
    expect(VatRateData::collect(['name' => 'x']))->toBeEmpty()
        ->and(VatRateData::collect(null))->toBeEmpty();
});
