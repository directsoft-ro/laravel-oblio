🇬🇧 English | [🇷🇴 Română](../ro/installation.md)

# Installation and configuration

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Environment](#environment)
- [Drivers](#drivers)
  - [Custom driver](#custom-driver)
- [Default CIF](#default-cif)
- [Retries and rate limits](#retries-and-rate-limits)

```bash
composer require directsoft/laravel-oblio
php artisan vendor:publish --tag="oblio-config"   # optional, creates config/oblio.php
```

## Environment

```dotenv
OBLIO_DRIVER=oblio                 # oblio | log | null | a custom driver
OBLIO_BASE_URI=https://www.oblio.eu/api   # default, rarely changed
OBLIO_CLIENT_ID=you@example.com    # the e-mail you log into Oblio with
OBLIO_CLIENT_SECRET=xxxxxxxx       # Oblio > Setari > Date Cont (changes when the password is reset)
OBLIO_CIF=RO12345678               # default company for every call without an explicit CIF
OBLIO_TIMEOUT=30                   # seconds
OBLIO_RETRY_TIMES=3                # total attempts on 429 / connection errors
OBLIO_RETRY_SLEEP_MS=1000
OBLIO_HTTP_USER_AGENT=             # optional
```

## Drivers

Oblio has no sandbox: every call made with real credentials creates real invoices, sends real e-Factura files to ANAF and changes real stock. Drivers let each environment choose how much of that happens without any change to application code. Production uses `oblio`. Staging and local development use `log`, to see the exact payloads without issuing documents. CI and tests use `null`, which needs no credentials or network. Because the driver is picked from `OBLIO_DRIVER`, the same code runs everywhere and only `.env` changes. For assertions in tests, use [`Oblio::fake()`](errors-and-testing.md#obliofake) instead.

| Driver | Behaviour |
|---|---|
| `oblio` | Calls the real API. |
| `log` | Sends nothing. Logs every call through the default logger and redacts personal data (client details, e-mails, phones, IBANs, API keys). The redacted keys are listed in `oblio.log.redact` and `oblio.log.redact_groups`. Good for staging. |
| `null` | Sends nothing and returns empty responses. |

```php
Oblio::driver('log')->series();   // use a specific driver once
```

Every driver is the same `OblioDriver` class, differing only in its transport (`HttpTransport`, `LogTransport` or `NullTransport`). Input validation (credentials, required fields) behaves identically everywhere. The only differences are that `log` and `null` send nothing and accept a missing CIF.

### Custom driver

`OblioManager` is a Laravel `Manager`, so you can register your own drivers with `extend()`. The callback receives the container and returns an `OblioDriverInterface`, usually an `OblioDriver` with a transport of your own (`Oblio\Oblio\Transport\Transport`: `authorize()`, `send()`, `download()`):

```php
use Illuminate\Contracts\Config\Repository;
use Oblio\Oblio\Drivers\OblioDriver;
use Oblio\Oblio\OblioManager;
use Oblio\Oblio\Transport\HttpTransport;

// AppServiceProvider::boot()
$this->app->make(OblioManager::class)->extend('audit', function ($app) {
    return new OblioDriver(new AuditTransport($app->make(HttpTransport::class)), $app->make(Repository::class));
});
```

Select it with `OBLIO_DRIVER=audit` or once with `Oblio::driver('audit')`. A custom driver gets no automatic tokens by itself: wrap it with [`withTokenProvider()`](authentication.md#custom-token-provider-withtokenprovider), using `$manager->tokenProvider($driver, $clientId, $clientSecret)`.

Methods that exist only on your driver class are forwarded by the facade and by `OblioInterface` to the current driver, so `Oblio::myExtraMethod()` works without going through `Oblio::driver()`.

## Default CIF

Every method that needs a company accepts a `?string $cif` as its last argument. When it is omitted, `config('oblio.cif')` is used. If neither is set, an `Oblio\Oblio\Exceptions\OblioCifMissingException` is thrown before any request is sent.

```php
use Oblio\Oblio\Exceptions\OblioCifMissingException;

try {
    Oblio::series();
} catch (OblioCifMissingException $e) {
    // set OBLIO_CIF or pass the CIF: Oblio::series('RO12345678')
}
```

The `null` driver never throws it: without a CIF it sends an empty one.

```php
Oblio::series();             // OBLIO_CIF
Oblio::series('RO99999999'); // another company on the same account
```

## Retries and rate limits

Oblio allows 30 requests per 100 seconds for document creation and 30 requests per 10 seconds for everything else. The package retries HTTP 429 and connection errors `retry.times` times in total.

Reads, document edits and cancel/restore are always retried. Requests that must not run twice (document creation, collect, delete, e-invoice sending, webhook changes) are retried **only when the payload has an `idempotencyKey`**, so a retry can never create a duplicate invoice or record a payment twice. Set `OBLIO_RETRY_TIMES=1` to disable retries.
