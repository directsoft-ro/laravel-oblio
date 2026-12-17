<?php

declare(strict_types=1);

use Oblio\Oblio\Data\Requests\Client;
use Oblio\Oblio\Data\Requests\ClientLocation;
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Data\Requests\Discount;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Requests\InvoiceListFilter;
use Oblio\Oblio\Data\Requests\Notice;
use Oblio\Oblio\Data\Requests\Product;
use Oblio\Oblio\Data\Requests\Proforma;
use Oblio\Oblio\Data\Requests\ReferenceDocument;
use Oblio\Oblio\Enums\CollectType;
use Oblio\Oblio\Enums\DiscountType;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Enums\ProductType;
use Oblio\Oblio\Enums\ReferenceDocumentType;

it('serializes an invoice with nested DTOs', function () {
    $invoice = new Invoice(
        cif: 'RO123',
        seriesName: 'FCT',
        client: new Client(name: 'Client SRL', vatPayer: true),
        products: [
            new Product(name: 'Cafea', price: '12.5', quantity: 2, productType: ProductType::Goods, vatIncluded: false),
            new Discount(
                name: 'Reducere',
                discount: 10,
                discountType: DiscountType::Percentage,
                discountAllAbove: true,
            ),
        ],
        clientLocation: new ClientLocation('PL', 'PL-1', 'Romania', 'Cluj', 'Cluj-Napoca', 'Str. B 3'),
        number: 5,
        salesAgent: 'Ana',
        referenceDocument: new ReferenceDocument(ReferenceDocumentType::Proforma, 'PR', 8),
        collect: new Collect(type: CollectType::Card, documentNumber: '1'),
        spvExtern: true,
    );

    expect($invoice->toArray())->toBe([
        'cif' => 'RO123',
        'seriesName' => 'FCT',
        'client' => ['name' => 'Client SRL', 'vatPayer' => 1],
        'products' => [
            ['name' => 'Cafea', 'price' => '12.5', 'quantity' => 2, 'vatIncluded' => 0, 'productType' => 'Marfa'],
            ['name' => 'Reducere', 'discount' => 10, 'discountType' => 'procentual', 'discountAllAbove' => 1],
        ],
        'clientLocation' => [
            'name' => 'PL',
            'identity' => 'PL-1',
            'country' => 'Romania',
            'state' => 'Cluj',
            'city' => 'Cluj-Napoca',
            'address' => 'Str. B 3',
        ],
        'number' => 5,
        'selesAgent' => 'Ana',
        'referenceDocument' => ['type' => 'Proforma', 'seriesName' => 'PR', 'number' => 8],
        'collect' => ['type' => 'Card', 'documentNumber' => '1'],
        'spvExtern' => 1,
        'disableAutoSeries' => 1,
    ]);
});

it('omits null fields and does not disable auto series without a number', function () {
    $proforma = new Proforma(
        cif: 'RO1',
        seriesName: 'PR',
        client: ['name' => 'X'],
        currency: 'EUR',
        noticeNumber: 'A1',
    );

    expect($proforma->toArray())->toBe([
        'cif' => 'RO1',
        'seriesName' => 'PR',
        'client' => ['name' => 'X'],
        'products' => [],
        'currency' => 'EUR',
        'noticeNumber' => 'A1',
    ]);
});

it('has no notice number on notices', function () {
    $notice = new Notice(cif: 'RO1', seriesName: 'AV', client: new Client('X'), useStock: true);

    expect(property_exists(Notice::class, 'noticeNumber'))->toBeFalse()
        ->and($notice->toArray())->toHaveKey('useStock', 1);
});

it('returns a changed copy with with()', function () {
    $base = new Client(name: 'A');
    $changed = $base->with(email: 'a@example.com');

    expect($base->toArray())->toBe(['name' => 'A'])
        ->and($changed->toArray())->toBe(['name' => 'A', 'email' => 'a@example.com'])
        ->and($changed)->not->toBe($base);
});

it('builds invoice list filters', function () {
    expect((new InvoiceListFilter(
        client: ['cif' => 'RO1'],
        draft: false,
        collected: true,
        issuedAfter: '2026-01-01',
        issuedBefore: '2026-01-31',
        withProducts: true,
        orderBy: 'issueDate',
        orderDir: 'ASC',
        page: 2,
        perPage: 50,
    ))->toArray())->toBe([
        'client' => ['cif' => 'RO1'],
        'draft' => 0,
        'collected' => 1,
        'issuedAfter' => '2026-01-01',
        'issuedBefore' => '2026-01-31',
        'withProducts' => 1,
        'orderBy' => 'issueDate',
        'orderDir' => 'ASC',
        'canceled' => -1,
        'limitPerPage' => 50,
        'offset' => 100,
    ]);
});

it('maps document types to reference types', function () {
    expect(DocumentType::Invoice->referenceType())->toBe(ReferenceDocumentType::Invoice)
        ->and(DocumentType::Proforma->referenceType())->toBe(ReferenceDocumentType::Proforma)
        ->and(DocumentType::Notice->referenceType())->toBe(ReferenceDocumentType::Notice);

    expect(fn () => DocumentType::TaxReceipt->referenceType())->toThrow(LogicException::class);
});
