---
name: laravel-oblio-development
description: >
  Configure and apply the Laravel Oblio package (Oblio.eu invoicing API) in Laravel applications:
  authorization, nomenclatures, invoices/proformas/notices, collect, cancel/restore/delete, e-Factura (SPV) and webhooks.
license: MIT
metadata:
  author: Ivan Stoianov
---

# Laravel Oblio

Use this skill when a Laravel application needs to issue or manage documents through the Oblio.eu API using `directsoft/laravel-oblio`.

## Primary Goal

- apply the `Oblio\Oblio\Facades\Oblio` facade (or inject `Oblio\Oblio\OblioInterface`) and the payload builders in the smallest correct way

## Workflow

### 1. Configure

- set `OBLIO_CLIENT_ID` (login e-mail), `OBLIO_CLIENT_SECRET` (Oblio > Setari > Date Cont) and `OBLIO_CIF` (default company)
- `OBLIO_DRIVER`: `oblio` (real API), `log` (logs requests), `null` (no-op, use in tests), or a custom driver registered with `app(OblioManager::class)->extend('name', fn ($app) => new OblioDriver($transport, $app->make(Repository::class)))`; methods only on a custom driver are callable directly on the facade
- optional: `php artisan vendor:publish --tag="oblio-config"`

### 2. Authorization (automatic)

With `OBLIO_CLIENT_ID` and `OBLIO_CLIENT_SECRET` set, tokens are requested, cached (Laravel cache, per client id) and renewed automatically; a 401 triggers one refresh and retry. Do not write token caching code.

For other Oblio accounts (multi-tenant) use an isolated instance with its own automatic token:

```php
$oblio = Oblio::withCredentials($tenant->oblio_email, $tenant->oblio_secret);
$oblio->createInvoice($invoice);
```

Manual tokens still work and take precedence: `Oblio::withToken($token)` (string or `AccessToken` from `Oblio::authorize()`). `Oblio::forgetToken()` drops a cached token. Bind `Oblio\Oblio\Auth\TokenStore` to store tokens elsewhere (also implement `LocksTokens` for cross-process locking). For tokens issued elsewhere (token broker, secret manager) use `Oblio::withTokenProvider(new TokenProvider(store: app(TokenStore::class), key: TokenProvider::key($email), authorize: fn (): AccessToken => ...))`, a new instance; `app(OblioManager::class)->tokenProvider($driver, $id, $secret)` gives a custom driver automatic tokens. Without credentials and token, API calls throw `Oblio\Oblio\Exceptions\OblioTokenMissingException` (an `UnexpectedValueException`).

### 3. Call the API

Use the facade, or type-hint `Oblio\Oblio\OblioInterface` for constructor injection (same methods, same singleton; `Oblio::fake()` applies to it too).

- nomenclatures: `companies()`, `vatRates()`, `clients($filters)`, `products($filters)`, `series()`, `languages()`, `management()`; each returns a `Collection` of typed readonly DTOs (`VatRateData`, `ClientData`, `ProductData` with `stock`, ...) from `Data\Responses`, with numbers/flags already cast and the original payload in `->raw`
- create: `createInvoice()`, `createProforma()`, `createNotice()`, `createTaxReceipt()` with the readonly DTOs `Data\Requests\Invoice` / `Proforma` / `Notice` / `TaxReceipt` (bon fiscal: invoice fields plus `operations: [new Operation(OperationType::Cash, 20)]`, types `cash`/`card`/`voucher`/`modern`) (named arguments; `cif`, `seriesName`, `client` required) or a plain array; return `DocumentData` (`seriesName`, `number`, `link`)
- edit: `updateInvoice()`, `updateProforma()`, `updateNotice()` with the same DTOs/arrays as create; `seriesName` + `number` identify the document, send the whole document
- manage: `getDocument`, `cancelDocument`, `restoreDocument`, `deleteDocument` (take `Enums\DocumentType`), `collectInvoice`, `listInvoices(new InvoiceListFilter(issuedAfter: '2026-01-01', collected: false, page: 0))` returns `Collection<InvoiceData>`; `listTaxReceipts()`, `listProformas()` and `listNotices()` take the same filter
- SPV: `sendEinvoice()` returns `EinvoiceStatusData` (`->status()` enum, `isSent()`, `hasErrors()`), `downloadEinvoice()` (raw archive string)
- webhooks: `createWebhook(WebhookTopic, $url, $apiKey)` (one topic per webhook: `stock`, `{Invoice|Proforma|Notice|TaxReceipt}/SaveDraft`, `{Invoice|Proforma|Notice}/Update`, `{Invoice|Proforma|Notice|TaxReceipt}/Cancel`, `Collect/Inserted`), `webhooks(?$topic, ?$cif)` (no CIF = every company), `webhook($id)`, `deleteWebhook($id)`; the endpoint must return `Oblio::webhookVerificationResponse($request)` with HTTP 200, check `X-Api-Key`, and dispatch a queued job for the JSON payload; put the route in `routes/api.php`, or exclude it from CSRF in `bootstrap/app.php` with `$middleware->preventRequestForgery(except: ['oblio/webhook'])` (Laravel 12: `validateCsrfTokens(except: [...])`)
- every method taking a CIF defaults to `config('oblio.cif')`; with neither set it throws `Oblio\Oblio\Exceptions\OblioCifMissingException`
- `authorize()` without a client id or secret (argument or config) throws `OblioClientIdMissingException` / `OblioClientSecretMissingException`; `withToken('')` throws `OblioEmptyTokenException`

## Examples

```php
use Oblio\Oblio\Data\Requests\{Client, Collect, Invoice, Product};
use Oblio\Oblio\Enums\CollectType;

$invoice = Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(name: $order->company, cif: $order->cif, email: $order->email),
    products: [new Product(name: 'Abonament', price: 100, vatName: 'Normala', vatPercentage: 19)],
    collect: new Collect(type: CollectType::Card, documentNumber: (string) $payment->id),
    idempotencyKey: 'order-'.$order->id,
));
```

Testing in a consuming app:

```php
$fake = Oblio::fake(['docs/invoice' => ['seriesName' => 'FCT', 'number' => '0001']]);
// ... run the code under test ...
$fake->assertDocumentCreated(DocumentType::Invoice, fn (array $payload) => $payload['client']['cif'] === 'RO1');
```

Alternatives: `Http::fake()` on `www.oblio.eu/api/*`, or `OBLIO_DRIVER=null`.

Artisan: `oblio:webhooks --topic= --cif=`, `oblio:webhooks:create {topic} {endpoint} --api-key= --cif=`, `oblio:webhooks:delete {id}`.

## Anti-patterns

- do not hardcode credentials; read them from config
- do not request a new token on every call; cache it below its lifetime (rate limit: 30 requests / 10s, document creation 30 / 100s)
- do not cache tokens manually or set tokens on the shared instance (there is no `setBearerToken()`); use `withCredentials()` (or `withToken()`)
- 429 and connection errors are retried automatically (`OBLIO_RETRY_TIMES`), but document creation only when it has an `idempotencyKey`
- use `idempotencyKey` when creating documents from retried jobs
- do not keep driver state across queued jobs: resolved drivers are reset before every job, so build per-job instances with `withCredentials()` / `withToken()`
- catch `Oblio\Oblio\Exceptions\OblioException` for API errors instead of generic HTTP exceptions, or `OblioThrowable` for every package exception

Full guide: `docs/en/` in the package (one page per API area; Romanian translation in `docs/ro/`).
