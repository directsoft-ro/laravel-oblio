🇬🇧 English | [🇷🇴 Română](../ro/nomenclatures.md)

# Nomenclatures

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Companies: `GET /nomenclature/companies`](#companies-get-nomenclaturecompanies)
- [VAT rates: `GET /nomenclature/vat_rates`](#vat-rates-get-nomenclaturevat_rates)
- [Clients: `GET /nomenclature/clients`](#clients-get-nomenclatureclients)
- [Products: `GET /nomenclature/products`](#products-get-nomenclatureproducts)
- [Series: `GET /nomenclature/series`](#series-get-nomenclatureseries)
- [Languages: `GET /nomenclature/languages`](#languages-get-nomenclaturelanguages)
- [Management (warehouses): `GET /nomenclature/management`](#management-warehouses-get-nomenclaturemanagement)

Every nomenclature method returns an `Illuminate\Support\Collection` of readonly DTOs from `Oblio\Oblio\Data\Responses`. Oblio sends numbers and flags as strings (`"19"`, `"1"`). The DTOs convert them to `float`, `int` and `bool`.

Each DTO also has:
- `->raw`: the original payload, for fields Oblio returns but does not document;
- `->toArray()`: the typed properties as an array.

If Oblio returns an unexpected shape, you get an empty collection instead of an error.

## Companies: `GET /nomenclature/companies`

Returns `Collection<int, CompanyData>`.

```php
foreach (Oblio::companies() as $company) {
    $company->cif;            // "RO12345678"
    $company->company;        // "Firma SRL"
    $company->userTypeAccess; // "admin"
}
```

## VAT rates: `GET /nomenclature/vat_rates`

Returns `Collection<int, VatRateData>` with `name`, `percent` (float) and `default` (bool).

```php
$rates = Oblio::vatRates();

$default = $rates->firstWhere('default', true);
$default->name;     // "Normala"
$default->percent;  // 19.0
```

Use them as `new Product(..., vatName: $default->name, vatPercentage: $default->percent)`.

## Clients: `GET /nomenclature/clients`

Returns `Collection<int, ClientData>`.

| Filter | Description |
|---|---|
| `name` | search by name |
| `clientCif` | search by CIF/CNP |
| `offset` | pagination, multiples of 250 (max 250 per page) |

`ClientData` has `name`, plus `cif`, `rc`, `code`, `address`, `state`, `city`, `country`, `iban`, `bank`, `email`, `phone` and `contact` (all nullable), and `vatPayer` (bool).

```php
$client = Oblio::clients(['clientCif' => 'RO37311090'])->first();
$client?->name;
$client?->vatPayer;   // true

// Page through every client
$offset = 0;
do {
    $page = Oblio::clients(['offset' => $offset]);
    $offset += 250;
} while ($page->count() === 250);
```

## Products: `GET /nomenclature/products`

Returns `Collection<int, ProductData>`.

| Filter | Description |
|---|---|
| `name`, `code` | search |
| `management` | warehouse (lists products as services) |
| `workStation` | work point of the warehouse |
| `includeUnsalable` | `1` to include unsalable products |
| `offset` | multiples of 250 |

`ProductData` fields:
- `name`, `code`, `description`, `measuringUnit`;
- `productType` (`?ProductType`, null for values the enum does not know);
- `price` (float), `currency`, `vatName`, `vatPercentage` (float), `vatIncluded` (bool);
- `stock`: `Collection<int, StockData>`, empty for services.

```php
use Oblio\Oblio\Enums\ProductType;

$product = Oblio::products(['code' => 'SKU-1'])->first();

$product->price;                       // 25.5
$product->productType === ProductType::Goods;
$product->stock->sum('quantity');      // total stock across warehouses

foreach ($product->stock as $stock) {
    $stock->management;   // "Magazin"
    $stock->workStation;  // "Sediu"
    $stock->quantity;     // 3.0
}
```

## Series: `GET /nomenclature/series`

Returns `Collection<int, SeriesData>` with `type`, `name`, `start`, `next` and `default` (bool).

```php
$series = Oblio::series()
    ->where('type', 'Factura')
    ->firstWhere('default', true);

$series->name;  // "FCT"
$series->next;  // "0051"
```

## Languages: `GET /nomenclature/languages`

Returns `Collection<int, LanguageData>` with `code` and `name`.

```php
Oblio::languages()->pluck('name', 'code');   // ['EN' => 'Engleza', ...]
```

Use the code as `new Invoice(..., language: 'EN')`.

## Management (warehouses): `GET /nomenclature/management`

Returns `Collection<int, ManagementData>` with `management`, `workStation` and `managementType`. Only available when stock management is enabled.

```php
foreach (Oblio::management() as $warehouse) {
    $warehouse->management;      // "Magazin"
    $warehouse->managementType;  // "Cantitativ Valorica"
}
```
