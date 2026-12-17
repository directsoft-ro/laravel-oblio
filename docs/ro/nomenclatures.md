[🇬🇧 English](../en/nomenclatures.md) | 🇷🇴 Română

# Nomenclatoare

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Firme: `GET /nomenclature/companies`](#firme-get-nomenclaturecompanies)
- [Cote TVA: `GET /nomenclature/vat_rates`](#cote-tva-get-nomenclaturevat_rates)
- [Clienți: `GET /nomenclature/clients`](#clienți-get-nomenclatureclients)
- [Produse: `GET /nomenclature/products`](#produse-get-nomenclatureproducts)
- [Serii: `GET /nomenclature/series`](#serii-get-nomenclatureseries)
- [Limbi: `GET /nomenclature/languages`](#limbi-get-nomenclaturelanguages)
- [Gestiuni: `GET /nomenclature/management`](#gestiuni-get-nomenclaturemanagement)

Fiecare metodă de nomenclator returnează un `Illuminate\Support\Collection` de DTO-uri readonly din `Oblio\Oblio\Data\Responses`. Oblio trimite numerele și flag-urile ca stringuri (`"19"`, `"1"`). DTO-urile le convertesc în `float`, `int` și `bool`.

Fiecare DTO are și:
- `->raw`: payload-ul original, pentru câmpurile pe care Oblio le returnează dar nu le documentează;
- `->toArray()`: proprietățile tipizate, ca array.

Dacă Oblio returnează o structură neașteptată, primești o colecție goală în loc de eroare.

## Firme: `GET /nomenclature/companies`

Returnează `Collection<int, CompanyData>`.

```php
foreach (Oblio::companies() as $company) {
    $company->cif;            // "RO12345678"
    $company->company;        // "Firma SRL"
    $company->userTypeAccess; // "admin"
}
```

## Cote TVA: `GET /nomenclature/vat_rates`

Returnează `Collection<int, VatRateData>` cu `name`, `percent` (float) și `default` (bool).

```php
$rates = Oblio::vatRates();

$default = $rates->firstWhere('default', true);
$default->name;     // "Normala"
$default->percent;  // 19.0
```

Folosește-le ca `new Product(..., vatName: $default->name, vatPercentage: $default->percent)`.

## Clienți: `GET /nomenclature/clients`

Returnează `Collection<int, ClientData>`.

| Filtru | Descriere |
|---|---|
| `name` | căutare după nume |
| `clientCif` | căutare după CIF/CNP |
| `offset` | paginare, multipli de 250 (maximum 250 pe pagină) |

`ClientData` are `name`, plus `cif`, `rc`, `code`, `address`, `state`, `city`, `country`, `iban`, `bank`, `email`, `phone` și `contact` (toate pot fi null), și `vatPayer` (bool).

```php
$client = Oblio::clients(['clientCif' => 'RO37311090'])->first();
$client?->name;
$client?->vatPayer;   // true

// Parcurge toți clienții, pagină cu pagină
$offset = 0;
do {
    $page = Oblio::clients(['offset' => $offset]);
    $offset += 250;
} while ($page->count() === 250);
```

## Produse: `GET /nomenclature/products`

Returnează `Collection<int, ProductData>`.

| Filtru | Descriere |
|---|---|
| `name`, `code` | căutare |
| `management` | gestiune (listează produsele ca servicii) |
| `workStation` | punctul de lucru al gestiunii |
| `includeUnsalable` | `1` pentru a include produsele nevandabile |
| `offset` | multipli de 250 |

Câmpurile `ProductData`:
- `name`, `code`, `description`, `measuringUnit`;
- `productType` (`?ProductType`, null pentru valori necunoscute enum-ului);
- `price` (float), `currency`, `vatName`, `vatPercentage` (float), `vatIncluded` (bool);
- `stock`: `Collection<int, StockData>`, goală pentru servicii.

```php
use Oblio\Oblio\Enums\ProductType;

$product = Oblio::products(['code' => 'SKU-1'])->first();

$product->price;                       // 25.5
$product->productType === ProductType::Goods;
$product->stock->sum('quantity');      // stocul total din toate gestiunile

foreach ($product->stock as $stock) {
    $stock->management;   // "Magazin"
    $stock->workStation;  // "Sediu"
    $stock->quantity;     // 3.0
}
```

## Serii: `GET /nomenclature/series`

Returnează `Collection<int, SeriesData>` cu `type`, `name`, `start`, `next` și `default` (bool).

```php
$series = Oblio::series()
    ->where('type', 'Factura')
    ->firstWhere('default', true);

$series->name;  // "FCT"
$series->next;  // "0051"
```

## Limbi: `GET /nomenclature/languages`

Returnează `Collection<int, LanguageData>` cu `code` și `name`.

```php
Oblio::languages()->pluck('name', 'code');   // ['EN' => 'Engleza', ...]
```

Folosește codul ca `new Invoice(..., language: 'EN')`.

## Gestiuni: `GET /nomenclature/management`

Returnează `Collection<int, ManagementData>` cu `management`, `workStation` și `managementType`. Disponibil doar când gestiunea de stoc este activată.

```php
foreach (Oblio::management() as $warehouse) {
    $warehouse->management;      // "Magazin"
    $warehouse->managementType;  // "Cantitativ Valorica"
}
```
