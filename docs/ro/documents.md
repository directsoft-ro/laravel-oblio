[🇬🇧 English](../en/documents.md) | 🇷🇴 Română

# Documente: facturi, proforme, avize, bonuri fiscale

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Crearea documentelor](#crearea-documentelor)
  - [Factură simplă](#factură-simplă)
  - [Refolosirea și modificarea unui DTO: `with()`](#refolosirea-și-modificarea-unui-dto-with)
  - [Client completat automat din ANAF](#client-completat-automat-din-anaf)
  - [Persoană fizică cu CNP](#persoană-fizică-cu-cnp)
  - [Punct de lucru al clientului (BT-71…BT-80)](#punct-de-lucru-al-clientului-bt-71bt-80)
  - [Reduceri](#reduceri)
  - [Monedă străină și limbă](#monedă-străină-și-limbă)
  - [Stoc (mărfuri dintr-o gestiune)](#stoc-mărfuri-dintr-o-gestiune)
  - [Factură încasată la emitere](#factură-încasată-la-emitere)
  - [Factură din proformă](#factură-din-proformă)
  - [Stornare totală](#stornare-totală)
  - [Stornare parțială](#stornare-parțială)
  - [Număr manual](#număr-manual)
  - [Proformă și aviz](#proformă-și-aviz)
  - [Bon fiscal](#bon-fiscal)
  - [Referință DTO](#referință-dto)
- [Citirea unui document: `GET /docs/{type}`](#citirea-unui-document-get-docstype)
- [Modificarea unui document: `PUT /docs/{type}`](#modificarea-unui-document-put-docstype)
- [Anulare și restaurare: `PUT /docs/{type}/cancel|restore`](#anulare-și-restaurare-put-docstypecancelrestore)
- [Ștergere: `DELETE /docs/{type}`](#ștergere-delete-docstype)
- [Încasare: `PUT /docs/invoice/collect`](#încasare-put-docsinvoicecollect)
- [Listarea facturilor: `GET /docs/invoice/list`](#listarea-facturilor-get-docsinvoicelist)
- [Listarea bonurilor fiscale: `GET /docs/tax_receipt/list`](#listarea-bonurilor-fiscale-get-docstax_receiptlist)
- [Listarea proformelor și avizelor: `GET /docs/{proforma,notice}/list`](#listarea-proformelor-și-avizelor-get-docsproformanoticelist)

## Crearea documentelor

| Endpoint Oblio | Metodă | DTO |
|---|---|---|
| `POST /docs/invoice` | `Oblio::createInvoice()` | `Data\Requests\Invoice` |
| `POST /docs/proforma` | `Oblio::createProforma()` | `Data\Requests\Proforma` |
| `POST /docs/notice` | `Oblio::createNotice()` | `Data\Requests\Notice` |
| `POST /docs/tax_receipt` | `Oblio::createTaxReceipt()` | `Data\Requests\TaxReceipt` |

| Document | Când se folosește |
|---|---|
| **Factură** (`Invoice`) | Documentul fiscal care înregistrează vânzarea. Se emite la livrarea bunurilor sau la prestarea serviciului, ori la încasarea unui avans. Generează TVA de plată, intră în contabilitate și se trimite în SPV (e-Factura). Nu se poate modifica după emitere: se corectează prin stornare. |
| **Proformă** (`Proforma`) | Ofertă sau cerere de plată înainte de vânzare. Nu are valoare fiscală, nu generează TVA, nu se trimite în SPV și nu afectează stocul. Clientul plătește pe baza ei, apoi emiți factura din proformă (`referenceDocument`). |
| **Aviz de însoțire a mărfii** (`Notice`) | Însoțește marfa la transport sau la livrare, când factura nu se emite pe loc (de exemplu livrări facturate ulterior, transfer între gestiuni, marfă trimisă în consignație sau spre probă). Descarcă stocul (`useStock`), conține date despre delegat și mijlocul de transport (`deputyName`, `deputyAuto`), dar nu generează TVA. Ulterior se emite factura pe baza avizului. |
| **Bon fiscal** (`TaxReceipt`) | Documentul pentru o vânzare cu amănuntul plătită pe loc, de obicei către o persoană fizică. Are aceleași câmpuri ca factura, plus `operations`: cum a fost încasată suma (numerar, card, voucher, plată modernă). |

Flux tipic: proformă → plată → factură; sau aviz → livrare → factură.

Payload-urile sunt DTO-uri `readonly` imutabile, construite cu argumente numite. Numele proprietăților sunt identice cu numele câmpurilor din Oblio, deci [documentația API Oblio](https://www.oblio.eu/api) se aplică direct. Câmpurile obligatorii nu au valoare implicită, așa că lipsa unui `client` sau a `price` pentru un produs este semnalată de PHP, de IDE și de PHPStan.

Fiecare metodă acceptă și un array simplu cu numele câmpurilor Oblio. Dacă `cif` lipsește din array, se folosește `OBLIO_CIF`. Dacă nici acesta nu e setat, se aruncă `OblioCifMissingException`. Metodele returnează `Oblio\Oblio\Data\Responses\DocumentData`:

```php
$doc->seriesName; // "FCT"
$doc->number;     // "0051"
$doc->link;       // link PDF
```

**Teste live:** când vrei să testezi emiterea unei facturi pe contul real, creează o serie separată în Oblio (Setari > Serii documente), de exemplu `TEST`. Facturile emise pe ea vor fi `TEST0001`, `TEST0002` etc. și nu vor ocupa numere din seria folosită în producție.

```php
Oblio::createInvoice(new Invoice(cif: config('oblio.cif'), seriesName: 'TEST', client: $client, products: $products));
```

### Factură simplă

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
        save: true,               // actualizează clientul salvat în Oblio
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
    idempotencyKey: 'order-'.$order->id,   // reîncercări sigure, fără duplicate
));
```

Același apel cu un array:

```php
Oblio::createInvoice([
    'seriesName' => 'FCT',
    'client' => ['name' => 'Client SRL', 'cif' => 'RO37311090'],
    'products' => [['name' => 'Consultanta', 'price' => 500, 'quantity' => 2, 'vatName' => 'Normala', 'vatPercentage' => 19]],
]);
```

### Refolosirea și modificarea unui DTO: `with()`

DTO-urile nu pot fi modificate. `with()` returnează o copie cu unele proprietăți schimbate:

```php
$template = new Invoice(cif: $cif, seriesName: 'FCT', client: $client, language: 'EN', currency: 'EUR');

Oblio::createInvoice($template->with(products: $items, idempotencyKey: 'order-1'));
Oblio::createInvoice($template->with(products: $otherItems, idempotencyKey: 'order-2'));
```

Construirea listei de produse dintr-o colecție:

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

### Client completat automat din ANAF

Cu `autocomplete: true`, Oblio preia automat datele firmei (denumire, adresă etc.) pe baza CIF-ului, din registrele publice. Nu mai trebuie să le ai salvate în aplicația ta și nici să le ții la zi.

```php
client: new Client(name: '-', cif: 'RO37311090', autocomplete: true),
```

**Cum funcționează:**

- Merge doar pentru **firme din România**: `cif` trebuie să fie CIF-ul unei firme românești. Pentru persoane fizice (CNP) sau clienți din alte țări, completează datele manual.
- `name` este obligatoriu în DTO, așa că trimiți un substituent (de exemplu `'-'`). Denumirea reală vine odată cu restul datelor preluate.
- Câmpurile pe care registrele publice nu le au (`email`, `phone`, `contact`, `iban`, `bank`) le trimiți în continuare tu.
- Valoarea implicită este `false`: fără `autocomplete`, Oblio folosește exact datele pe care le trimiți.

**Când îl folosești:** ai doar CIF-ul clientului (de exemplu dintr-un formular de comandă B2B) sau vrei ca factura să aibă datele oficiale actuale, ca să eviți respingeri în e-Factura din cauza unei adrese sau denumiri greșite.

**Exemplu complet:**

```php
Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(
        name: '-',                        // substituent, vine din autocompletare
        cif: $order->company_cif,         // ex. 'RO37311090'
        email: $order->billing_email,     // nu vine din registre, îl trimiți tu
        autocomplete: true,
        save: true,                       // actualizează clientul salvat în Oblio
    ),
    products: $products,
));
```

Cu `save: true`, Oblio actualizează și clientul din nomenclatorul contului, astfel încât facturile următoare emise din interfață folosesc aceleași date.

> Validează CIF-ul înainte de a-l trimite (de exemplu cu cifra de control). Documentația Oblio nu descrie ce se întâmplă dacă CIF-ul nu este găsit, așa că tratează orice eroare a API-ului ca pe orice altă eroare de emitere.

### Persoană fizică cu CNP

```php
client: new Client(name: 'Ion Popescu', cif: '1900101123456', address: 'Str. A 2', city: 'Iasi', state: 'Iasi'),
```

### Punct de lucru al clientului (BT-71…BT-80)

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

### Reduceri

O reducere este o linie în `products` și se aplică produsului de deasupra. Cu `discountAllAbove: true` se aplică tuturor produselor de deasupra care nu au reducere.

```php
use Oblio\Oblio\Data\Requests\Discount;
use Oblio\Oblio\Enums\DiscountType;

products: [
    new Product(name: 'Laptop', price: 4000),
    new Product(name: 'Mouse', price: 100),
    new Discount(name: 'Reducere 10%', discount: 10, discountType: DiscountType::Percentage, discountAllAbove: true),
    new Discount(name: 'Voucher', discount: 50),   // valoare fixă (DiscountType::Value este implicit)
],
```

### Monedă străină și limbă

```php
new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    currency: 'EUR',
    exchangeRate: 4.97,          // omite pentru a folosi setarea firmei
    language: 'EN',
    products: [
        new Product(name: 'Software license', price: 100, nameTranslation: 'Licenta software', measuringUnitTranslation: 'pcs'),
    ],
);
```

### Stoc (mărfuri dintr-o gestiune)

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

### Factură încasată la emitere

```php
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Enums\CollectType;

collect: new Collect(type: CollectType::Card, documentNumber: $payment->reference),
collect: new Collect(type: CollectType::Receipt, seriesName: 'CH'),   // chitanță: seria este obligatorie
```

### Factură din proformă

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

`ReferenceDocumentType` numește factura, proforma și avizul. Când ai deja un `DocumentType`, convertește-l cu `referenceType()` (un bon fiscal nu poate fi document de referință, deci `DocumentType::TaxReceipt->referenceType()` aruncă `LogicException`):

```php
new ReferenceDocument(DocumentType::Proforma->referenceType(), 'PR', '0008');
```

### Stornare totală

```php
Oblio::createInvoice(new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: $client,
    referenceDocument: new ReferenceDocument(ReferenceDocumentType::Invoice, 'FCT', '0051', refund: true),
));
```

### Stornare parțială

```php
Oblio::createInvoice(new Invoice(
    cif: $cif,
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    referenceDocument: new ReferenceDocument(ReferenceDocumentType::Invoice, 'FCT', '0051'),
    products: [new Product(name: 'Consultanta', price: 500, quantity: -1)],
));
```

### Număr manual

```php
new Invoice(cif: $cif, seriesName: 'FCT', client: $client, products: $products, number: 120);
// trimite number=120 și disableAutoSeries=1
```

### Proformă și aviz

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

### Bon fiscal

Bonul fiscal primește aceleași câmpuri ca factura, plus `operations`: câte un `Operation` pentru fiecare modalitate de plată, cu suma ei.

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

Tipuri de plată (`OperationType`): `Cash` (`cash`, numerar), `Card` (`card`), `Voucher` (`voucher`), `Modern` (`modern`, plată modernă).

### Referință DTO

Câmpurile **îngroșate** sunt obligatorii.

`Invoice`, `Proforma`, `Notice`, `TaxReceipt` (comune):

| Proprietate | Tip | Note |
|---|---|---|
| **`cif`** | string | firma emitentă |
| **`seriesName`** | string | din `Oblio::series()` |
| **`client`** | `Client`\|array | |
| `products` | listă de `Product`\|`Discount`\|array | implicit `[]` (o stornare totală nu are nevoie de produse) |
| `clientLocation` | `ClientLocation`\|array | |
| `issueDate`, `dueDate` | `Y-m-d` | `issueDate` este implicit data de azi |
| `number` | int\|string | număr manual, setează `disableAutoSeries=1` |
| `language` | string | cod din `Oblio::languages()`, implicit RO |
| `precision` | int | între 2 și 4 |
| `currency`, `exchangeRate` | string, float | |
| `issuerName`, `issuerId` | string | întocmit de, CNP |
| `deputyName`, `deputyIdentityCard`, `deputyAuto` | string | delegat |
| `salesAgent` | string | trimis ca `selesAgent` (ortografia Oblio) |
| `mentions`, `internalNote` | string | |
| `workStation` | string | doar pentru stoc |
| `sendEmail` | bool | |
| `orderNumber` | string | BT-13 |
| `contractNumber`, `contractNumberDate` | string | BT-12 |
| `receptionNotice`, `projectNumber`, `buyerIdentifier` | string | referințe e-Factura |
| `clientAccountReference` | string | BT-19 |
| `idempotencyKey` | string | deduplicare, permite reîncercări sigure |

Doar pe `Invoice`: `noticeNumber` (BT-16), `deliveryDate`, `collectDate`, `referenceDocument`, `collect`, `useStock`, `spvExtern`. Doar pe `Proforma`: `noticeNumber`. Doar pe `Notice`: `useStock`. `TaxReceipt` are toate câmpurile din `Invoice`, plus `operations`.

`Product`: **`name`**, **`price`**, `quantity` (implicit 1), `code`, `codeClient`, `codeEAN`, `description`, `measuringUnit`, `currency`, `exchangeRate`, `vatName`, `vatPercentage`, `vatIncluded`, `management`, `productType` (`ProductType`), `nameTranslation`, `measuringUnitTranslation`, `save`.

`Discount`: **`name`**, **`discount`**, `discountType` (implicit `DiscountType::Value`), `discountAllAbove`.

`Client`: **`name`**, `cif`, `rc`, `code`, `address`, `state`, `city`, `country`, `iban`, `bank`, `email`, `phone`, `contact`, `vatPayer`, `save`, `autocomplete`.

`ClientLocation`: **`name`**, **`identity`**, **`country`**, **`state`**, **`city`**, **`address`**, `postalCode`.

`Collect`: **`type`** (`CollectType`), `seriesName`, `documentNumber`, `value`, `issueDate`, `mentions`.

`Operation`: **`type`** (`OperationType`), **`value`**.

`ReferenceDocument`: **`type`** (`ReferenceDocumentType`), **`seriesName`**, **`number`**, `refund`.

Valorile booleene se trimit ca `0`/`1`, enum-urile ca valoarea lor Oblio, iar proprietățile null sunt omise.

## Citirea unui document: `GET /docs/{type}`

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

`DocumentType` este `Invoice`, `Proforma`, `Notice` sau `TaxReceipt`. La fel pentru anulare, restaurare și ștergere.

## Modificarea unui document: `PUT /docs/{type}`

`updateInvoice()`, `updateProforma()` și `updateNotice()` înlocuiesc un document existent cu payload-ul trimis. Oblio îl găsește după **`seriesName` și `number`**, deci ambele sunt obligatorii. Trimite documentul complet (client, produse, date), nu doar câmpurile modificate. Payload-ul se trimite ca JSON și primește aceleași DTO-uri ca la creare:

```php
$doc = Oblio::updateInvoice(new Invoice(
    cif: 'RO12345678',
    seriesName: 'FCT',
    number: '0051',                       // documentul de modificat
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    products: [new Product(name: 'Consultanta', price: 600, vatName: 'Normala', vatPercentage: 19)],
));

Oblio::updateProforma(['seriesName' => 'PR', 'number' => '0008', 'client' => [...], 'products' => [...]]);
```

Aici `number` identifică documentul, deci `disableAutoSeries` nu se trimite. `cif` este implicit `OBLIO_CIF`.

Endpoint-ul este folosit de SDK-ul PHP oficial Oblio ([OblioSoftware/OblioApi](https://github.com/OblioSoftware/OblioApi)), dar nu este descris pe [oblio.eu/api](https://www.oblio.eu/api). Ce se mai poate modifica (de exemplu după trimiterea facturii în SPV) decide Oblio. Fiecare modificare reușită declanșează [webhook-ul](webhooks.md#evenimente) `{Type}/Update` corespunzător.

## Anulare și restaurare: `PUT /docs/{type}/cancel|restore`

```php
Oblio::cancelDocument(DocumentType::Invoice, 'FCT', '0051');
Oblio::restoreDocument(DocumentType::Invoice, 'FCT', '0051');
```

## Ștergere: `DELETE /docs/{type}`

Doar **ultimul** document dintr-o serie poate fi șters.

```php
Oblio::deleteDocument(DocumentType::Proforma, 'PR', '0008');
Oblio::deleteDocument(DocumentType::Invoice, 'FCT', '0051', deleteCollect: true, idempotencyKey: 'del-0051');
```

## Încasare: `PUT /docs/invoice/collect`

```php
$doc = Oblio::collectInvoice('FCT', '0051', new Collect(
    type: CollectType::PaymentOrder,
    documentNumber: 'OP 7001',
    value: 250,                 // parțial; implicit totalul
    issueDate: '2026-12-16',
));
$doc->collects;
```

Tipuri de încasare (`CollectType`): `Receipt` (Chitanta, necesită `seriesName`), `FiscalReceipt`, `FiscalReceiptCard`, `OtherCash`, `PaymentOrder`, `PostalOrder`, `Card`, `Cheque`, `PromissoryNote`, `OtherBank`, `CashOnDelivery`.

## Listarea facturilor: `GET /docs/invoice/list`

```php
use Oblio\Oblio\Data\Requests\InvoiceListFilter;

$invoices = Oblio::listInvoices(new InvoiceListFilter(
    issuedAfter: '2026-01-01',
    issuedBefore: '2026-12-31',
    client: ['cif' => 'RO37311090'],   // sau email / phone / code
    collected: false,                  // neîncasate; null (implicit) = ignoră
    canceled: false,
    withProducts: true,
    withCollects: true,
    withEinvoiceStatus: true,
    orderBy: 'issueDate',
    orderDir: 'DESC',
    page: 0,                           // de la zero, perPage implicit 100 (maximum)
));   // Collection<int, InvoiceData>

$total = $invoices->sum('total');

foreach ($invoices as $invoice) {
    $invoice->id;                // int
    $invoice->seriesName.$invoice->number;
    $invoice->total;             // float
    $invoice->canceled;          // bool
    $invoice->client?->name;     // ClientData (clientId, cif, email, ...)
    $invoice->einvoiceStatus?->isSent();
    $invoice->products;          // Collection<int, ProductData>, cu withProducts
    $invoice->collects;          // Collection<int, CollectData>, cu withCollects
}
```

`InvoiceData` are:
- `id`, `seriesName`, `number`, `issueDate`, `dueDate`;
- `currency`, `exchangeRate`, `total`, `precision`;
- `draft`, `canceled`;
- `link`, `einvoiceLink`;
- `client`, `einvoiceStatus`, `products` și `collects`.

Celelalte câmpuri returnate de Oblio (`issuerName`, `mentions`, ...) sunt în `$invoice->raw`. Funcționează și un array simplu de filtre.

## Listarea bonurilor fiscale: `GET /docs/tax_receipt/list`

Primește aceleași filtre ca facturile și returnează tot `InvoiceData`:

```php
$receipts = Oblio::listTaxReceipts(new InvoiceListFilter(issuedAfter: '2026-01-01', withCollects: true));
```

## Listarea proformelor și avizelor: `GET /docs/{proforma,notice}/list`

`listProformas()` și `listNotices()` primesc același `InvoiceListFilter` (sau array) și returnează `Collection<int, InvoiceData>`:

```php
$proformas = Oblio::listProformas(new InvoiceListFilter(issuedAfter: '2026-01-01', canceled: false));
$notices = Oblio::listNotices(new InvoiceListFilter(client: ['cif' => 'RO37311090']));
```

Documentația publică descrie doar listarea facturilor. SDK-ul PHP oficial Oblio listează proformele și avizele prin același endpoint, deci câmpurile sunt aceleași; ce este specific acestor documente găsești în `->raw`.
