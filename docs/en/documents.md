🇬🇧 English | [🇷🇴 Română](../ro/documents.md)

# Documents: invoices, proformas, notices, tax receipts

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Creating documents](#creating-documents)
  - [Simple invoice](#simple-invoice)
  - [Reusing and changing a DTO: `with()`](#reusing-and-changing-a-dto-with)
  - [Client autocompleted from ANAF](#client-autocompleted-from-anaf)
  - [Individual (person) with CNP](#individual-person-with-cnp)
  - [Client work point (BT-71…BT-80)](#client-work-point-bt-71bt-80)
  - [Discounts](#discounts)
  - [Foreign currency and language](#foreign-currency-and-language)
  - [Stock (goods from a warehouse)](#stock-goods-from-a-warehouse)
  - [Invoice paid on issue](#invoice-paid-on-issue)
  - [Invoice from a proforma](#invoice-from-a-proforma)
  - [Full credit note (storno)](#full-credit-note-storno)
  - [Partial credit note](#partial-credit-note)
  - [Manual number](#manual-number)
  - [Proforma and notice](#proforma-and-notice)
  - [Tax receipt](#tax-receipt)
  - [DTO reference](#dto-reference)
- [Reading a document: `GET /docs/{type}`](#reading-a-document-get-docstype)
- [Editing a document: `PUT /docs/{type}`](#editing-a-document-put-docstype)
- [Cancel and restore: `PUT /docs/{type}/cancel|restore`](#cancel-and-restore-put-docstypecancelrestore)
- [Delete: `DELETE /docs/{type}`](#delete-delete-docstype)
- [Collecting payment: `PUT /docs/invoice/collect`](#collecting-payment-put-docsinvoicecollect)
- [Listing invoices: `GET /docs/invoice/list`](#listing-invoices-get-docsinvoicelist)
- [Listing tax receipts: `GET /docs/tax_receipt/list`](#listing-tax-receipts-get-docstax_receiptlist)
- [Listing proformas and notices: `GET /docs/{proforma,notice}/list`](#listing-proformas-and-notices-get-docsproformanoticelist)

## Creating documents

| Oblio endpoint | Method | DTO |
|---|---|---|
| `POST /docs/invoice` | `Oblio::createInvoice()` | `Data\Requests\Invoice` |
| `POST /docs/proforma` | `Oblio::createProforma()` | `Data\Requests\Proforma` |
| `POST /docs/notice` | `Oblio::createNotice()` | `Data\Requests\Notice` |
| `POST /docs/tax_receipt` | `Oblio::createTaxReceipt()` | `Data\Requests\TaxReceipt` |

| Document | When to use it |
|---|---|
| **Invoice** (`Invoice`) | The fiscal document that records the sale. Issued when goods are delivered or a service is performed, or when an advance payment is received. It creates VAT due, goes into the accounts and is sent to SPV (e-Factura). It cannot be changed after it is issued: it is corrected with a credit note (storno). |
| **Proforma** (`Proforma`) | A quote or payment request before the sale. It has no fiscal value, creates no VAT, is not sent to SPV and does not affect stock. The client pays based on it, then you issue the invoice from the proforma (`referenceDocument`). |
| **Notice** (`Notice`, aviz de însoțire a mărfii) | A delivery note that accompanies goods in transport or on delivery when the invoice is not issued on the spot (for example deliveries invoiced later, transfers between warehouses, goods sent on consignment or for trial). It moves stock (`useStock`) and holds delegate and transport data (`deputyName`, `deputyAuto`), but creates no VAT. The invoice is issued later, based on the notice. |
| **Tax receipt** (`TaxReceipt`, bon fiscal) | The receipt for a retail sale paid on the spot, usually to an individual. It has the same fields as an invoice, plus `operations`: how the amount was paid (cash, card, voucher, modern payment). |

Typical flows: proforma → payment → invoice; or notice → delivery → invoice.

Payloads are immutable `readonly` DTOs built with named arguments. Property names match the Oblio field names, so the [Oblio API docs](https://www.oblio.eu/api) apply directly. Required fields have no default, so a missing `client` or product `price` is caught by PHP, your IDE and PHPStan.

Each method also accepts a plain array with the Oblio field names. If `cif` is missing from an array, `OBLIO_CIF` is used. If that is not set either, `OblioCifMissingException` is thrown. They return `Oblio\Oblio\Data\Responses\DocumentData`:

```php
$doc->seriesName; // "FCT"
$doc->number;     // "0051"
$doc->link;       // PDF link
```

**Live testing:** to test issuing an invoice on the real account, create a separate series in Oblio (Setari > Serii documente), for example `TEST`. Invoices issued on it are numbered `TEST0001`, `TEST0002` and so on, and do not use up numbers in your production series.

```php
Oblio::createInvoice(new Invoice(cif: config('oblio.cif'), seriesName: 'TEST', client: $client, products: $products));
```

### Simple invoice

```php
use Oblio\Oblio\Data\Requests\{Client, Invoice, Product};
use Oblio\Oblio\Facades\Oblio;

$invoice = Oblio::createInvoice(new Invoice(
    cif: 'RO12345678',
    seriesName: 'FCT',
    client: new Client(
        name: 'Client SRL',
        cif: 'RO37311090',
        rc: 'J40/1/2020',
        address: 'Str. Exemplu 1',
        city: 'Bucuresti',
        state: 'Bucuresti',
        country: 'Romania',
        email: 'contabilitate@client.ro',
        vatPayer: true,
        save: true,               // update the saved client in Oblio
    ),
    products: [
        new Product(
            name: 'Consultanta',
            price: 500,
            quantity: 2,
            measuringUnit: 'ora',
            vatName: 'Normala',
            vatPercentage: 19,
            vatIncluded: false,
        ),
    ],
    dueDate: now()->addDays(15)->toDateString(),
    idempotencyKey: 'order-'.$order->id,   // safe retries, no duplicates
));
```

The same call with an array:

```php
Oblio::createInvoice([
    'seriesName' => 'FCT',
    'client' => ['name' => 'Client SRL', 'cif' => 'RO37311090'],
    'products' => [['name' => 'Consultanta', 'price' => 500, 'quantity' => 2, 'vatName' => 'Normala', 'vatPercentage' => 19]],
]);
```

### Reusing and changing a DTO: `with()`

DTOs cannot be modified. `with()` returns a copy with some properties changed:

```php
$template = new Invoice(cif: $cif, seriesName: 'FCT', client: $client, language: 'EN', currency: 'EUR');

Oblio::createInvoice($template->with(products: $items, idempotencyKey: 'order-1'));
Oblio::createInvoice($template->with(products: $otherItems, idempotencyKey: 'order-2'));
```

Building a product list from a collection:

```php
products: $order->lines->map(fn ($line) => new Product(
    name: $line->name,
    price: $line->price,
    quantity: $line->quantity,
    code: $line->sku,
    vatName: 'Normala',
    vatPercentage: 19,
))->all(),
```

### Client autocompleted from ANAF

With `autocomplete: true`, Oblio fills in the company's data (name, address, etc.) automatically from the CIF, using the public registers. You no longer need to store that data in your app or keep it up to date.

```php
client: new Client(name: '-', cif: 'RO37311090', autocomplete: true),
```

**How it works:**

- It only works for **Romanian companies**: `cif` must be the CIF of a Romanian company. For individuals (CNP) or foreign clients, fill in the data manually.
- `name` is required by the DTO, so you send a placeholder (for example `'-'`). The real name arrives with the rest of the fetched data.
- Fields the public registers don't have (`email`, `phone`, `contact`, `iban`, `bank`) are still yours to send.
- The default is `false`: without `autocomplete`, Oblio uses exactly the data you send.

**When to use it:** you only have the client's CIF (for example from a B2B checkout form), or you want the invoice to carry the current official data, to avoid e-Factura rejections caused by a wrong address or name.

**Full example:**

```php
Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(
        name: '-',                        // placeholder, filled by autocomplete
        cif: $order->company_cif,         // e.g. 'RO37311090'
        email: $order->billing_email,     // not in the registers, send it yourself
        autocomplete: true,
        save: true,                       // update the client saved in Oblio
    ),
    products: $products,
));
```

With `save: true`, Oblio also updates the client in the account's client list, so later invoices issued from the Oblio interface use the same data.

> Validate the CIF before sending it (for example with its check digit). The Oblio documentation doesn't describe what happens when the CIF isn't found, so handle any API error like any other issuing error.

### Individual (person) with CNP

```php
client: new Client(name: 'Ion Popescu', cif: '1900101123456', address: 'Str. A 2', city: 'Iasi', state: 'Iasi'),
```

### Client work point (BT-71…BT-80)

```php
use Oblio\Oblio\Data\Requests\ClientLocation;

clientLocation: new ClientLocation(
    name: 'Punct lucru Cluj',
    identity: 'PL-01',
    country: 'Romania',
    state: 'Cluj',
    city: 'Cluj-Napoca',
    address: 'Str. B 3',
    postalCode: '400000',
),
```

### Discounts

A discount is a line in `products`, applied to the product above it. With `discountAllAbove: true` it applies to every product above that has no discount.

```php
use Oblio\Oblio\Data\Requests\Discount;
use Oblio\Oblio\Enums\DiscountType;

products: [
    new Product(name: 'Laptop', price: 4000),
    new Product(name: 'Mouse', price: 100),
    new Discount(name: 'Reducere 10%', discount: 10, discountType: DiscountType::Percentage, discountAllAbove: true),
    new Discount(name: 'Voucher', discount: 50),   // fixed value (DiscountType::Value is the default)
],
```

### Foreign currency and language

```php
new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    currency: 'EUR',
    exchangeRate: 4.97,          // omit to use the company setting
    language: 'EN',
    products: [
        new Product(name: 'Software license', price: 100, nameTranslation: 'Licenta software', measuringUnitTranslation: 'pcs'),
    ],
);
```

### Stock (goods from a warehouse)

```php
use Oblio\Oblio\Enums\ProductType;

new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    workStation: 'Sediu',
    useStock: true,
    products: [
        new Product(name: 'Cafea', price: 25, quantity: 3, code: 'CAF-1', management: 'Magazin', productType: ProductType::Goods),
    ],
);
```

### Invoice paid on issue

```php
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Enums\CollectType;

collect: new Collect(type: CollectType::Card, documentNumber: $payment->reference),
collect: new Collect(type: CollectType::Receipt, seriesName: 'CH'),   // receipt (chitanta): series required
```

### Invoice from a proforma

```php
use Oblio\Oblio\Data\Requests\ReferenceDocument;
use Oblio\Oblio\Enums\ReferenceDocumentType;

Oblio::createInvoice(new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    referenceDocument: new ReferenceDocument(ReferenceDocumentType::Proforma, 'PR', '0008'),
));
```

`ReferenceDocumentType` names the invoice, the proforma and the notice. When you already have a `DocumentType`, convert it with `referenceType()` (a tax receipt cannot be a reference document, so `DocumentType::TaxReceipt->referenceType()` throws a `LogicException`):

```php
new ReferenceDocument(DocumentType::Proforma->referenceType(), 'PR', '0008');
```

### Full credit note (storno)

```php
Oblio::createInvoice(new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    referenceDocument: new ReferenceDocument(ReferenceDocumentType::Invoice, 'FCT', '0051', refund: true),
));
```

### Partial credit note

```php
Oblio::createInvoice(new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    referenceDocument: new ReferenceDocument(ReferenceDocumentType::Invoice, 'FCT', '0051'),
    products: [new Product(name: 'Consultanta', price: 500, quantity: -1)],
));
```

### Manual number

```php
new Invoice(cif: $cif, seriesName: 'FCT', client: $client, products: $products, number: 120);
// sends number=120 and disableAutoSeries=1
```

### Proforma and notice

```php
use Oblio\Oblio\Data\Requests\{Notice, Proforma};

$proforma = Oblio::createProforma(new Proforma(
    cif: $cif, seriesName: 'PR', client: $client, products: $products, dueDate: '2026-12-31',
));

$notice = Oblio::createNotice(new Notice(
    cif: $cif, seriesName: 'AV', client: $client, products: $products, useStock: true,
    deputyName: 'Ion Ionescu', deputyIdentityCard: 'IS123456', deputyAuto: 'IS-01-ABC',
));
```

### Tax receipt

A tax receipt takes the same fields as an invoice, plus `operations`: one `Operation` per payment method, with its amount.

```php
use Oblio\Oblio\Data\Requests\{Operation, TaxReceipt};
use Oblio\Oblio\Enums\OperationType;

$receipt = Oblio::createTaxReceipt(new TaxReceipt(
    cif: $cif, seriesName: 'BF', client: new Client(name: 'Persoana fizica'), products: $products,
    operations: [
        new Operation(OperationType::Cash, 15),
        new Operation(OperationType::Card, 5),
    ],
));
```

Payment types (`OperationType`): `Cash` (`cash`), `Card` (`card`), `Voucher` (`voucher`), `Modern` (`modern`, modern payment methods).

### DTO reference

**Bold** fields are required.

`Invoice`, `Proforma`, `Notice`, `TaxReceipt` (shared):

| Property | Type | Notes |
|---|---|---|
| **`cif`** | string | issuing company |
| **`seriesName`** | string | from `Oblio::series()` |
| **`client`** | `Client`\|array | |
| `products` | list of `Product`\|`Discount`\|array | default `[]` (a full storno needs none) |
| `clientLocation` | `ClientLocation`\|array | |
| `issueDate`, `dueDate` | `Y-m-d` | `issueDate` defaults to today |
| `number` | int\|string | manual number, sets `disableAutoSeries=1` |
| `language` | string | code from `Oblio::languages()`, default RO |
| `precision` | int | 2 to 4 |
| `currency`, `exchangeRate` | string, float | |
| `issuerName`, `issuerId` | string | prepared by, CNP |
| `deputyName`, `deputyIdentityCard`, `deputyAuto` | string | delegate |
| `salesAgent` | string | sent as `selesAgent` (Oblio's spelling) |
| `mentions`, `internalNote` | string | |
| `workStation` | string | stock only |
| `sendEmail` | bool | |
| `orderNumber` | string | BT-13 |
| `contractNumber`, `contractNumberDate` | string | BT-12 |
| `receptionNotice`, `projectNumber`, `buyerIdentifier` | string | e-Factura references |
| `clientAccountReference` | string | BT-19 |
| `idempotencyKey` | string | de-duplication, enables safe retries |

Only on `Invoice`: `noticeNumber` (BT-16), `deliveryDate`, `collectDate`, `referenceDocument`, `collect`, `useStock`, `spvExtern`. Only on `Proforma`: `noticeNumber`. Only on `Notice`: `useStock`. `TaxReceipt` has every `Invoice` field, plus `operations`.

`Product`: **`name`**, **`price`**, `quantity` (default 1), `code`, `codeClient`, `codeEAN`, `description`, `measuringUnit`, `currency`, `exchangeRate`, `vatName`, `vatPercentage`, `vatIncluded`, `management`, `productType` (`ProductType`), `nameTranslation`, `measuringUnitTranslation`, `save`.

`Discount`: **`name`**, **`discount`**, `discountType` (default `DiscountType::Value`), `discountAllAbove`.

`Client`: **`name`**, `cif`, `rc`, `code`, `address`, `state`, `city`, `country`, `iban`, `bank`, `email`, `phone`, `contact`, `vatPayer`, `save`, `autocomplete`.

`ClientLocation`: **`name`**, **`identity`**, **`country`**, **`state`**, **`city`**, **`address`**, `postalCode`.

`Collect`: **`type`** (`CollectType`), `seriesName`, `documentNumber`, `value`, `issueDate`, `mentions`.

`Operation`: **`type`** (`OperationType`), **`value`**.

`ReferenceDocument`: **`type`** (`ReferenceDocumentType`), **`seriesName`**, **`number`**, `refund`.

Booleans are sent as `0`/`1`, enums as their Oblio value, and null properties are left out.

## Reading a document: `GET /docs/{type}`

```php
use Oblio\Oblio\Enums\DocumentType;

$doc = Oblio::getDocument(DocumentType::Invoice, 'FCT', '0051');
$doc->documentType; // "Factura"
$doc->link;
foreach ($doc->collects as $collect) {   // Collection<int, CollectData>
    $collect->issueDate;
    $collect->type;    // ?CollectType
    $collect->number;
    $collect->value;   // float
}
```

`DocumentType` is `Invoice`, `Proforma`, `Notice` or `TaxReceipt`. The same applies to cancel, restore and delete.

## Editing a document: `PUT /docs/{type}`

`updateInvoice()`, `updateProforma()` and `updateNotice()` replace an existing document with the payload you send. Oblio finds it by **`seriesName` and `number`**, so both are required. Send the whole document (client, products, dates), not only the fields that changed. The payload is sent as JSON and takes the same DTOs as creation:

```php
$doc = Oblio::updateInvoice(new Invoice(
    cif: 'RO12345678',
    seriesName: 'FCT',
    number: '0051',                       // the document to edit
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    products: [new Product(name: 'Consultanta', price: 600, vatName: 'Normala', vatPercentage: 19)],
));

Oblio::updateProforma(['seriesName' => 'PR', 'number' => '0008', 'client' => [...], 'products' => [...]]);
```

Here `number` identifies the document, so `disableAutoSeries` is not sent. The `cif` defaults to `OBLIO_CIF`.

This endpoint is used by Oblio's official PHP SDK ([OblioSoftware/OblioApi](https://github.com/OblioSoftware/OblioApi)) but is not described on [oblio.eu/api](https://www.oblio.eu/api). What can still be edited (for example after the invoice was sent to SPV) is decided by Oblio. Every successful edit triggers the matching `{Type}/Update` [webhook](webhooks.md#events).

## Cancel and restore: `PUT /docs/{type}/cancel|restore`

```php
Oblio::cancelDocument(DocumentType::Invoice, 'FCT', '0051');
Oblio::restoreDocument(DocumentType::Invoice, 'FCT', '0051');
```

## Delete: `DELETE /docs/{type}`

Only the **last** document in a series can be deleted.

```php
Oblio::deleteDocument(DocumentType::Proforma, 'PR', '0008');
Oblio::deleteDocument(DocumentType::Invoice, 'FCT', '0051', deleteCollect: true, idempotencyKey: 'del-0051');
```

## Collecting payment: `PUT /docs/invoice/collect`

```php
$doc = Oblio::collectInvoice('FCT', '0051', new Collect(
    type: CollectType::PaymentOrder,
    documentNumber: 'OP 7001',
    value: 250,                 // partial; default is the full total
    issueDate: '2026-12-16',
));
$doc->collects;
```

Collect types (`CollectType`): `Receipt` (Chitanta, needs `seriesName`), `FiscalReceipt`, `FiscalReceiptCard`, `OtherCash`, `PaymentOrder`, `PostalOrder`, `Card`, `Cheque`, `PromissoryNote`, `OtherBank`, `CashOnDelivery`.

## Listing invoices: `GET /docs/invoice/list`

```php
use Oblio\Oblio\Data\Requests\InvoiceListFilter;

$invoices = Oblio::listInvoices(new InvoiceListFilter(
    issuedAfter: '2026-01-01',
    issuedBefore: '2026-12-31',
    client: ['cif' => 'RO37311090'],   // or email / phone / code
    collected: false,                  // unpaid; null (default) = ignore
    canceled: false,
    withProducts: true,
    withCollects: true,
    withEinvoiceStatus: true,
    orderBy: 'issueDate',
    orderDir: 'DESC',
    page: 0,                           // zero-based, perPage defaults to 100 (max)
));   // Collection<int, InvoiceData>

$total = $invoices->sum('total');

foreach ($invoices as $invoice) {
    $invoice->id;                // int
    $invoice->seriesName.$invoice->number;
    $invoice->total;             // float
    $invoice->canceled;          // bool
    $invoice->client?->name;     // ClientData (clientId, cif, email, ...)
    $invoice->einvoiceStatus?->isSent();
    $invoice->products;          // Collection<int, ProductData>, with withProducts
    $invoice->collects;          // Collection<int, CollectData>, with withCollects
}
```

`InvoiceData` has:
- `id`, `seriesName`, `number`, `issueDate`, `dueDate`;
- `currency`, `exchangeRate`, `total`, `precision`;
- `draft`, `canceled`;
- `link`, `einvoiceLink`;
- `client`, `einvoiceStatus`, `products` and `collects`.

Other fields Oblio returns (`issuerName`, `mentions`, ...) are in `$invoice->raw`. A plain array of filters works as well.

## Listing tax receipts: `GET /docs/tax_receipt/list`

Takes the same filters as invoices and returns the same `InvoiceData`:

```php
$receipts = Oblio::listTaxReceipts(new InvoiceListFilter(issuedAfter: '2026-01-01', withCollects: true));
```

## Listing proformas and notices: `GET /docs/{proforma,notice}/list`

`listProformas()` and `listNotices()` take the same `InvoiceListFilter` (or array) and return `Collection<int, InvoiceData>`:

```php
$proformas = Oblio::listProformas(new InvoiceListFilter(issuedAfter: '2026-01-01', canceled: false));
$notices = Oblio::listNotices(new InvoiceListFilter(client: ['cif' => 'RO37311090']));
```

The public documentation describes only the invoice list. Oblio's official PHP SDK lists proformas and notices through the same endpoint, so expect the same fields; anything specific to these documents is in `->raw`.
