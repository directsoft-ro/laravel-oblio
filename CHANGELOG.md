# Release Notes

## [Unreleased](https://github.com/directsoft-ro/laravel-oblio/compare/v0.4.0...master)

## [v0.4.0](https://github.com/directsoft-ro/laravel-oblio/compare/v0.3.0...v0.4.0) - 2026-12-17

### Added
- `oblio.log.redact` and `oblio.log.redact_groups` configure the payload keys the `log` driver redacts. The defaults are the keys redacted before.

### Changed
- `LogTransport` receives the redacted keys through its constructor; the `SENSITIVE_KEYS` and `SENSITIVE_GROUPS` constants are removed. Subclasses that read them must use the config instead.

### Fixed
- `collectInvoice()`, `deleteDocument()`, `sendEinvoice()` and webhook deletion are no longer retried after a timeout or a 429 unless they carry an `idempotencyKey`, so a payment can no longer be recorded twice and a successful delete is no longer reported as failed.
- `Oblio::fake()` answers with the most specific programmed response (an exact path, then the wildcard with the most literal characters) instead of the first match, so `respondWith('docs/invoice', ...)` is no longer hidden by an earlier `respondWith('docs/*', ...)`.
- The token lock lasts as long as the slowest token request can take (`timeout` × `retry.times` plus the pauses, at least 10 seconds) instead of 10 seconds, and processes wait for it just as long instead of 5 seconds, so concurrent workers no longer request tokens in parallel when Oblio is slow.
- A token response without `request_time` is taken as issued now, so it is cached instead of being requested again on every call; the cache keeps the filled-in value.

### Documentation
- The authentication docs warn that changing `oblio.client_id` / `oblio.client_secret` at runtime does not switch the account of the default driver; use `withCredentials()`.
- The `oblio.driver` config comment: an unknown driver name throws an `InvalidArgumentException`; only an empty value falls back to `null`.

## [v0.3.0](https://github.com/directsoft-ro/laravel-oblio/compare/v0.2.0...v0.3.0) - 2026-12-17

### Added
- `updateInvoice()`, `updateProforma()` and `updateNotice()` edit an existing document (`PUT /docs/{type}`, sent as JSON), found by the `seriesName` and `number` in the payload.
- `listProformas()` and `listNotices()`, with the same `InvoiceListFilter` as `listInvoices()`.
- `webhook($id)` reads one webhook (`GET /webhooks/{id}`), and `webhooks()` takes optional `topic` and `cif` filters.
- `oblio:webhooks --topic= --cif=` filters the listed webhooks; an unknown topic fails without calling Oblio.
- `Oblio\Oblio\OblioInterface` contract, the injectable equivalent of the `Oblio` facade. It is bound to the same singleton, and `Oblio::fake()` applies to injected instances. `Oblio\Oblio\Oblio` implements every API method explicitly instead of only through `__call`. The API methods are declared once in `OblioApiInterface`, which `OblioInterface` and `OblioDriverInterface` extend.
- `OblioTokenMissingException`, `OblioBaseUriMissingException` and `OblioInvalidClientIdException`. They replace the plain `UnexpectedValueException` thrown for a missing token, an empty base URI and a client id that is not an e-mail, so every package exception now implements `OblioThrowable`. They extend `UnexpectedValueException`, so existing catches keep working.

### Changed
- `OblioApiInterface::webhooks()` now has the optional parameters `$topic` and `$cif`. Custom implementations of the interface must add them.
- `HttpTransport::send()` honours `$asJson` for PUT and DELETE too. The driver sends cancel, restore, delete, collect and webhook deletion with `asJson: false`, so those requests are unchanged; custom transports receive the flag accordingly.
- The `oblio:webhooks*` commands depend on `OblioInterface` instead of the concrete `Oblio` class.
- `HttpTransport` receives Laravel's HTTP client `Factory` through its constructor instead of calling the `Http` facade, and the manager resolves it from the container. Code that builds `HttpTransport` by hand must pass the factory.
- `Facades\Oblio::fake()` resolves its dependencies from the facade application instead of the global `app()` / `config()` helpers.

### Documentation
- Webhooks guide: what webhooks are, every event with when it fires, and how to exclude the endpoint from CSRF protection (`preventRequestForgery()`, or `validateCsrfTokens()` on Laravel 12).
- `withTokenProvider()`, custom drivers with `OblioManager::extend()`, `OBLIO_BASE_URI` and the driver reset between queued jobs are documented.
- Every option in `config/oblio.php` is documented, and the README is available in Romanian.

## [v0.2.0](https://github.com/directsoft-ro/laravel-oblio/compare/v0.1.0...v0.2.0) - 2026-12-17

### Added
- Full Oblio API coverage: authorization, nomenclatures, invoices/proformas/notices (create, get, cancel, restore, delete), collect, invoice list, e-Factura (SPV) and webhooks.
- Immutable request DTOs with named arguments in `Oblio\Oblio\Data\Requests` (`Invoice`, `Proforma`, `Notice`, `Client`, `ClientLocation`, `Product`, `Discount`, `Collect`, `ReferenceDocument`, `InvoiceListFilter`), with `with()` for modified copies, and enums for fixed values.
- Typed, immutable response DTOs in `Oblio\Oblio\Data\Responses` (`CompanyData`, `VatRateData`, `ClientData`, `ProductData`, `StockData`, `SeriesData`, `LanguageData`, `ManagementData`, `DocumentData`, `CollectData`, `InvoiceData`, `EinvoiceStatusData`, `WebhookData`, `AccessToken`). Each keeps the original payload in `raw`.
- Automatic tokens: with `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET` set, tokens are requested, cached per client id (`oblio.token` config), renewed before expiry and refreshed once on 401. Pluggable `TokenStore` (with optional `LocksTokens` for cross-process locking), `Oblio::forgetToken()`.
- `Oblio::withCredentials()` and `Oblio::withToken()` for isolated, per-tenant driver instances. Cached drivers are forgotten between queued jobs.
- `OblioFake::assertAuthorized()`.
- Retries on HTTP 429 and connection errors (document creation only with an `idempotencyKey`).
- `OblioCifMissingException` when no CIF is passed and `OBLIO_CIF` is not set.
- `OblioClientIdMissingException` and `OblioClientSecretMissingException` when a token is requested without a client id or secret.
- `OblioEmptyTokenException` when `withToken()` receives an empty token.
- `OblioException` with `isRateLimited()`, `isUnauthorized()` and `isConnectionError()`.
- `Oblio::fake()` with assertions for testing applications.
- `oblio:webhooks`, `oblio:webhooks:create` and `oblio:webhooks:delete` commands.
- `log` driver with redaction of personal data, and a `null` driver.
- Developer documentation in English (`docs/en/`) and Romanian (`docs/ro/`), linked separately from `README.md`.
- `OblioThrowable` interface implemented by every package exception.
- Tax receipts (bon fiscal): `TaxReceipt` request with `Operation` / `OperationType` payment lines, `createTaxReceipt()`, `listTaxReceipts()` and `DocumentType::TaxReceipt` for get, cancel, restore and delete. `OblioDriverInterface` gains both methods.
- Documentation for client autocomplete from ANAF.

### Changed

- Removed `setBearerToken()`, `getBearerToken()`, `setTokenProvider()` and `getTokenProvider()`. Drivers are configured only through immutable copies: `withToken()` and `withTokenProvider()`. The shared instance, including the one created by `Oblio::fake()`, is never changed. `withToken('')` throws `OblioEmptyTokenException` (an `InvalidArgumentException`).
- `Oblio::fake()` replaces every driver (`oblio`, `log`, `null`), not only the default one.
- The `null` and `log` drivers return a token valid for an hour, so it is cached instead of requested on every call.
- `DocumentType::referenceType()` maps to `ReferenceDocumentType`.
- Drivers now delegate to a `Transport` (`HttpTransport`, `LogTransport`, `NullTransport`, `Testing\FakeTransport`) instead of extending the HTTP driver. Configuration is injected by the manager. The `oblio`, `log` and `null` drivers are all `OblioDriver` with a different transport, and credentials are validated the same way on every driver.


## [v0.1.0](https://github.com/directsoft-ro/laravel-oblio/releases/tag/v0.1.0) - 2026-12-16

Initial pre-release.
