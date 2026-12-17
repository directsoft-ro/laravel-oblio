<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Data\Requests\Client;
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Requests\InvoiceListFilter;
use Oblio\Oblio\Data\Requests\Operation;
use Oblio\Oblio\Data\Requests\Product;
use Oblio\Oblio\Data\Requests\TaxReceipt;
use Oblio\Oblio\Enums\CollectType;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Enums\OperationType;
use Oblio\Oblio\Facades\Oblio;

beforeEach(function () {
    config(['oblio.cif' => 'RO123']);
    $this->withCachedToken();
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => [
        'documentType' => 'Factura',
        'seriesName' => 'FCT',
        'number' => '0008',
        'link' => 'https://www.oblio.eu/utils/show_file/x',
        'collects' => [['type' => 'Ordin de plata', 'value' => 100]],
    ]])]);
});

it('creates an invoice from a builder as json', function () {
    $document = Oblio::createInvoice(
        new Invoice(
            cif: 'RO123',
            seriesName: 'FCT',
            client: new Client(name: 'Client SRL', cif: 'RO1'),
            products: [new Product(name: 'Servicii', price: 100)],
        ),
    );

    expect($document->seriesName)->toBe('FCT')
        ->and($document->number)->toBe('0008')
        ->and($document->link)->toBe('https://www.oblio.eu/utils/show_file/x');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://www.oblio.eu/api/docs/invoice'
        && $request->isJson()
        && $request['client'] === ['name' => 'Client SRL', 'cif' => 'RO1']
        && $request['products'] === [['name' => 'Servicii', 'price' => 100, 'quantity' => 1]]);
});

it('creates proformas and notices from arrays with the default cif', function (string $method, string $path) {
    Oblio::{$method}(['seriesName' => 'PR', 'client' => ['name' => 'X'], 'products' => []]);

    Http::assertSent(fn (Request $request): bool => $request->url() === "https://www.oblio.eu/api/docs/{$path}"
        && $request['cif'] === 'RO123');
})->with([
    ['createProforma', 'proforma'],
    ['createNotice', 'notice'],
]);

it('gets a document', function (DocumentType $type) {
    Oblio::getDocument($type, 'FCT', 8);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === "https://www.oblio.eu/api/docs/{$type->value}?cif=RO123&seriesName=FCT&number=8");
})->with(DocumentType::cases());

it('cancels and restores documents with form data', function (DocumentType $type, string $method, string $action) {
    Oblio::{$method}($type, 'FCT', '0008');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === "https://www.oblio.eu/api/docs/{$type->value}/{$action}"
        && $request->isForm()
        && $request['seriesName'] === 'FCT'
        && $request['number'] === '0008');
})->with(DocumentType::cases())->with([
    ['cancelDocument', 'cancel'],
    ['restoreDocument', 'restore'],
]);

it('deletes a document', function () {
    Oblio::deleteDocument(DocumentType::Invoice, 'FCT', 8, deleteCollect: true, idempotencyKey: 'k1');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'https://www.oblio.eu/api/docs/invoice'
        && str_contains($request->body(), 'deleteCollect=1')
        && $request['idempotencyKey'] === 'k1');
});

it('collects an invoice', function () {
    $collect = new Collect(type: CollectType::PaymentOrder, documentNumber: 'OP 7001');

    $document = Oblio::collectInvoice('FCT', 8, $collect);

    expect($document->collects)->toHaveCount(1);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === 'https://www.oblio.eu/api/docs/invoice/collect'
        && $request['collect'] === ['type' => 'Ordin de plata', 'documentNumber' => 'OP 7001']);
});

it('lists invoices', function () {
    Oblio::listInvoices(new InvoiceListFilter(issuedAfter: '2026-01-01'));

    Http::assertSent(fn (Request $request): bool => str_starts_with(
        $request->url(),
        'https://www.oblio.eu/api/docs/invoice/list?',
    )
        && $request['issuedAfter'] === '2026-01-01');
});

it('creates a tax receipt with its payment operations', function () {
    Oblio::createTaxReceipt(new TaxReceipt(
        cif: 'RO123',
        seriesName: 'BF',
        client: new Client(name: 'Persoana fizica'),
        products: [new Product(name: 'Cafea', price: 20)],
        operations: [new Operation(OperationType::Cash, 15), new Operation(OperationType::Card, 5.5)],
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://www.oblio.eu/api/docs/tax_receipt'
        && $request->isJson()
        && $request['operations'] === [['type' => 'cash', 'value' => 15], ['type' => 'card', 'value' => 5.5]]);
});

it('lists tax receipts', function () {
    Oblio::listTaxReceipts(new InvoiceListFilter(issuedAfter: '2026-01-01'));

    Http::assertSent(fn (Request $request): bool => str_starts_with(
        $request->url(),
        'https://www.oblio.eu/api/docs/tax_receipt/list?',
    )
        && $request['cif'] === 'RO123'
        && $request['issuedAfter'] === '2026-01-01');
});

it('updates a document as json, keeping seriesName and number', function (string $method, string $path) {
    $document = Oblio::{$method}([
        'seriesName' => 'FCT',
        'number' => '0008',
        'client' => ['name' => 'Client SRL'],
        'products' => [['name' => 'Servicii', 'price' => 120]],
    ]);

    expect($document->number)->toBe('0008');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === "https://www.oblio.eu/api/docs/{$path}"
        && $request->isJson()
        && $request['cif'] === 'RO123'
        && $request['seriesName'] === 'FCT'
        && $request['number'] === '0008'
        && $request['products'] === [['name' => 'Servicii', 'price' => 120]]);
})->with([
    ['updateInvoice', 'invoice'],
    ['updateProforma', 'proforma'],
    ['updateNotice', 'notice'],
]);

it('updates an invoice from a builder', function () {
    Oblio::updateInvoice(new Invoice(
        cif: 'RO123',
        seriesName: 'FCT',
        number: '0008',
        client: new Client(name: 'Client SRL'),
        products: [new Product(name: 'Servicii', price: 120)],
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === 'https://www.oblio.eu/api/docs/invoice'
        && $request->isJson()
        && $request['number'] === '0008'
        && ! isset($request['disableAutoSeries']));
});

it('lists proformas and notices', function (string $method, string $path) {
    Oblio::{$method}(new InvoiceListFilter(issuedAfter: '2026-01-01'));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && str_starts_with($request->url(), "https://www.oblio.eu/api/docs/{$path}/list?")
        && $request['cif'] === 'RO123'
        && $request['issuedAfter'] === '2026-01-01');
})->with([
    ['listProformas', 'proforma'],
    ['listNotices', 'notice'],
]);
