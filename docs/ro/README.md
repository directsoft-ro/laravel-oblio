[🇬🇧 English](../en/README.md) | 🇷🇴 Română

# Laravel Oblio: ghid pentru dezvoltatori

**Cuprins**

- [Pornire rapidă](#pornire-rapidă)
- [Injectarea dependențelor](#injectarea-dependențelor)
- [Arhitectură](#arhitectură)
- [Harta endpoint-urilor](#harta-endpoint-urilor)

`directsoft/laravel-oblio` integrează [API-ul REST Oblio.eu](https://www.oblio.eu/api) în Laravel.

| Ghid | Conținut |
|---|---|
| [Instalare și configurare](installation.md) | `.env`, config, drivere, drivere proprii, reîncercări |
| [Autentificare](authentication.md) | Tokenuri automate, `withCredentials()`, stocare personalizată a tokenului, `withTokenProvider()`, tokenuri manuale |
| [Nomenclatoare](nomenclatures.md) | firme, cote TVA, clienți, produse, serii, limbi, gestiuni |
| [Documente](documents.md) | facturi, proforme, avize: creare, citire, modificare, anulare, restaurare, ștergere, încasare, listare |
| [e-Factura (SPV)](einvoice.md) | trimitere în SPV, statusuri, descărcarea arhivei |
| [Webhooks](webhooks.md) | topicuri, verificare, comenzi Artisan |
| [Erori și testare](errors-and-testing.md) | `OblioException`, limite de rată, `Oblio::fake()` |

## Pornire rapidă

```php
use Oblio\Oblio\Data\Requests\{Client, Invoice, Product};
use Oblio\Oblio\Facades\Oblio;

// Tokenurile sunt cerute, puse în cache și reînnoite automat din OBLIO_CLIENT_ID / OBLIO_CLIENT_SECRET.

$invoice = Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO12345678'),
    products: [new Product(name: 'Consultanta', price: 500, vatName: 'Normala', vatPercentage: 19)],
));

return redirect($invoice->link); // PDF
```

## Injectarea dependențelor

`Oblio\Oblio\OblioInterface` este echivalentul injectabil al fațadei: aceleași metode (`driver()`, `withToken()`, `withCredentials()`, `forgetToken()`, `webhookVerificationResponse()` și toate metodele API), rezolvate la același singleton. `Oblio::fake()` se aplică și instanțelor injectate.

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

## Arhitectură

```
Facades\Oblio | OblioInterface -> Oblio -> OblioManager -> OblioDriver (o metodă per endpoint, validarea datelor)
                                                          -> Transport: HttpTransport | LogTransport | NullTransport | Testing\FakeTransport
```

- `Data\Requests` (DTO-uri imutabile pentru cereri), `Data\Responses` (DTO-uri imutabile și tipizate pentru răspunsuri; fiecare păstrează payload-ul original în `raw`), `Enums` și `Exceptions` nu depind de HTTP. `tests/ArchTest.php` verifică acest lucru.
- Driverele construiesc payload-urile. Doar clasele `Transport` comunică prin rețea.
- `oblio`, `log`, `null` și `fake` sunt toate `OblioDriver` (`OblioFake` îl extinde cu aserțiuni) și diferă doar prin transport, deci fiecare endpoint se comportă la fel pe orice driver.
- Metodele API sunt declarate o singură dată, în `OblioApiInterface`. `OblioInterface` (fațadă și injectare) și `OblioDriverInterface` (drivere) o extind și adaugă doar gestionarea proprie a tokenurilor.
- `tests/Unit/FacadeDocblockTest.php` verifică faptul că `OblioInterface` declară toate metodele din `OblioDriverInterface` și că docblock-urile `@method` ale fațadei corespund cu `OblioInterface`.

## Harta endpoint-urilor

| Endpoint Oblio | Metodă | Returnează |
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
| `GET /docs/einvoice` | `downloadEinvoice()` | `string` (arhivă) |
| `POST /webhooks` | `createWebhook()` | `WebhookData` |
| `GET /webhooks` | `webhooks()` | `Collection<WebhookData>` |
| `GET /webhooks/{id}` | `webhook()` | `WebhookData` |
| `DELETE /webhooks/{id}` | `deleteWebhook()` | `WebhookData` |
