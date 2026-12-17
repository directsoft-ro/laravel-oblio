🇬🇧 English | [🇷🇴 Română](../ro/README.md)

# Laravel Oblio: developer guide

**Contents**

- [Quick start](#quick-start)
- [Dependency injection](#dependency-injection)
- [Architecture](#architecture)
- [Endpoint map](#endpoint-map)

`directsoft/laravel-oblio` wraps the [Oblio.eu REST API](https://www.oblio.eu/api) for Laravel.

| Guide | Covers |
|---|---|
| [Installation and configuration](installation.md) | `.env`, config, drivers, custom drivers, retries |
| [Authentication](authentication.md) | Automatic tokens, `withCredentials()`, custom token store, `withTokenProvider()`, manual tokens |
| [Nomenclatures](nomenclatures.md) | companies, VAT rates, clients, products, series, languages, management |
| [Documents](documents.md) | invoices, proformas, notices: create, get, edit, cancel, restore, delete, collect, list |
| [e-Factura (SPV)](einvoice.md) | sending to SPV, statuses, downloading the archive |
| [Webhooks](webhooks.md) | topics, verification, Artisan commands |
| [Errors and testing](errors-and-testing.md) | `OblioException`, rate limits, `Oblio::fake()` |

## Quick start

```php
use Oblio\Oblio\Data\Requests\{Client, Invoice, Product};
use Oblio\Oblio\Facades\Oblio;

// Tokens are requested, cached and renewed automatically from OBLIO_CLIENT_ID / OBLIO_CLIENT_SECRET.

$invoice = Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO12345678'),
    products: [new Product(name: 'Consultanta', price: 500, vatName: 'Normala', vatPercentage: 19)],
));

return redirect($invoice->link); // PDF
```

## Dependency injection

`Oblio\Oblio\OblioInterface` is the injectable equivalent of the facade: the same methods (`driver()`, `withToken()`, `withCredentials()`, `forgetToken()`, `webhookVerificationResponse()` and every API method), resolved to the same singleton. `Oblio::fake()` also applies to injected instances.

```php
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Responses\DocumentData;
use Oblio\Oblio\OblioInterface;

final readonly class IssueInvoice
{
    public function __construct(private OblioInterface $oblio) {}

    public function __invoke(Invoice $invoice): DocumentData
    {
        return $this->oblio->createInvoice($invoice);
    }
}
```

## Architecture

```
Facades\Oblio | OblioInterface -> Oblio -> OblioManager -> OblioDriver (one method per endpoint, input validation)
                                                          -> Transport: HttpTransport | LogTransport | NullTransport | Testing\FakeTransport
```

- `Data\Requests` (immutable request DTOs), `Data\Responses` (immutable, typed response DTOs; each keeps the original payload in `raw`), `Enums` and `Exceptions` have no dependency on HTTP. `tests/ArchTest.php` enforces this.
- Drivers build payloads. Only `Transport` classes talk to the network.
- `oblio`, `log`, `null` and `fake` are all `OblioDriver` (`OblioFake` extends it with assertions) and differ only in their transport, so every endpoint behaves the same on every driver.
- The API methods are declared once, in `OblioApiInterface`. `OblioInterface` (facade and injection) and `OblioDriverInterface` (drivers) extend it and add only their own token handling.
- `tests/Unit/FacadeDocblockTest.php` checks that `OblioInterface` declares every `OblioDriverInterface` method and that the facade's `@method` docblocks match `OblioInterface`.

## Endpoint map

| Oblio endpoint | Method | Returns |
|---|---|---|
| `POST /authorize/token` | `Oblio::authorize()` | `AccessToken` |
| `GET /nomenclature/companies` | `Oblio::companies()` | `Collection<CompanyData>` |
| `GET /nomenclature/vat_rates` | `Oblio::vatRates()` | `Collection<VatRateData>` |
| `GET /nomenclature/clients` | `Oblio::clients()` | `Collection<ClientData>` |
| `GET /nomenclature/products` | `Oblio::products()` | `Collection<ProductData>` |
| `GET /nomenclature/series` | `Oblio::series()` | `Collection<SeriesData>` |
| `GET /nomenclature/languages` | `Oblio::languages()` | `Collection<LanguageData>` |
| `GET /nomenclature/management` | `Oblio::management()` | `Collection<ManagementData>` |
| `POST /docs/{invoice,proforma,notice}` | `createInvoice()`, `createProforma()`, `createNotice()` | `DocumentData` |
| `GET /docs/{type}` | `getDocument()` | `DocumentData` |
| `PUT /docs/{invoice,proforma,notice}` | `updateInvoice()`, `updateProforma()`, `updateNotice()` | `DocumentData` |
| `PUT /docs/{type}/cancel` | `cancelDocument()` | `DocumentData` |
| `PUT /docs/{type}/restore` | `restoreDocument()` | `DocumentData` |
| `DELETE /docs/{type}` | `deleteDocument()` | `DocumentData` |
| `PUT /docs/invoice/collect` | `collectInvoice()` | `DocumentData` |
| `GET /docs/invoice/list` | `listInvoices()` | `Collection<InvoiceData>` |
| `GET /docs/{proforma,notice}/list` | `listProformas()`, `listNotices()` | `Collection<InvoiceData>` |
| `POST /docs/einvoice` | `sendEinvoice()` | `EinvoiceStatusData` |
| `GET /docs/einvoice` | `downloadEinvoice()` | `string` (archive) |
| `POST /webhooks` | `createWebhook()` | `WebhookData` |
| `GET /webhooks` | `webhooks()` | `Collection<WebhookData>` |
| `GET /webhooks/{id}` | `webhook()` | `WebhookData` |
| `DELETE /webhooks/{id}` | `deleteWebhook()` | `WebhookData` |
