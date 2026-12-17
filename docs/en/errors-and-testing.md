🇬🇧 English | [🇷🇴 Română](../ro/errors-and-testing.md)

# Errors and testing

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Exceptions](#exceptions)
- [Testing your application](#testing-your-application)
  - [`Oblio::fake()`](#obliofake)
  - [`Http::fake()`](#httpfake)
  - [`null` and `log` drivers](#null-and-log-drivers)

## Exceptions

| Exception | When |
|---|---|
| `Oblio\Oblio\Exceptions\OblioTokenMissingException` | An API call has no token: no explicit token and no configured credentials. A programming error. Extends `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioBaseUriMissingException` | `oblio.base_uri` is empty. A configuration error. Extends `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioInvalidClientIdException` | The client id is not a valid e-mail address. Extends `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioCifMissingException` | No CIF was passed and `OBLIO_CIF` is not set. Thrown before any request. A configuration error, not an API error. Extends `UnexpectedValueException`, so existing catches keep working. |
| `Oblio\Oblio\Exceptions\OblioClientIdMissingException` | No client id was passed and `OBLIO_CLIENT_ID` is not set, when a token is requested. Extends `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioClientSecretMissingException` | No client secret was passed and `OBLIO_CLIENT_SECRET` is not set, when a token is requested. Extends `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioEmptyTokenException` | `withToken()` received an empty token. Extends `InvalidArgumentException`. |
| `Oblio\Oblio\Exceptions\OblioException` | The API answered with an error (HTTP 4xx/5xx, or HTTP 200 with an error `status`), or the connection failed. |

Every exception defined by the package implements `Oblio\Oblio\Exceptions\OblioThrowable`, so one `catch` handles them all:

```php
use Oblio\Oblio\Exceptions\OblioThrowable;

try {
    Oblio::createInvoice($invoice);
} catch (OblioThrowable $e) {
    report($e);
}
```

To react to specific cases:

```php
use Oblio\Oblio\Exceptions\OblioException;

try {
    $invoice = Oblio::createInvoice($invoice);
} catch (OblioException $e) {
    $e->status;              // HTTP or Oblio status, 0 for connection errors
    $e->getMessage();        // Oblio's statusMessage, e.g. "Seria FCT nu exista"
    $e->response?->json();   // full response

    if ($e->isUnauthorized()) {
        // automatic tokens are already refreshed and retried once: the credentials are wrong
    }

    if ($e->isRateLimited() || $e->isConnectionError()) {
        $this->release(60);   // inside a job
    }

    throw $e;
}
```

Rate limits and retries are covered in [installation](installation.md#retries-and-rate-limits).

## Testing your application

### `Oblio::fake()`

Swaps every driver (`oblio`, `log`, `null`, including instances from `withCredentials()` and `withToken()`) for one in-memory fake. No HTTP requests are made and no token is needed. Instances created with `withCredentials()` request a fake token, which you can check with `assertAuthorized()`.

```php
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Facades\Oblio;

it('issues an invoice when the order is paid', function () {
    $fake = Oblio::fake([
        'docs/invoice' => ['seriesName' => 'FCT', 'number' => '0001', 'link' => 'https://oblio.test/pdf'],
        'nomenclature/*' => [],
    ]);

    $order = Order::factory()->create();
    $order->markAsPaid();

    $fake->assertDocumentCreated(DocumentType::Invoice, fn (array $payload) =>
        $payload['client']['cif'] === $order->company_cif
        && $payload['products'][0]['price'] === $order->total);

    expect($order->fresh()->invoice_number)->toBe('0001');
});
```

| Method | |
|---|---|
| `respondWith($pathPattern, $data)` | Data returned for a path (`*` wildcards). When several patterns match, an exact path wins, then the most specific wildcard, whatever the order they were programmed in. A string is returned by `downloadEinvoice()`. |
| `assertSent($path, ?fn (array $payload, string $method): bool)` | |
| `assertNotSent($path, ?callback)` | |
| `assertNothingSent()` | |
| `assertDocumentCreated(DocumentType, ?fn (array $payload): bool)` | |
| `recorded(?$path)` | Raw list of calls. |

Paths are relative to the API: `docs/invoice`, `docs/invoice/cancel`, `nomenclature/series`, `webhooks/7`, and so on.

### `Http::fake()`

To test the real HTTP layer, fake the Oblio URLs:

```php
Http::fake([
    'www.oblio.eu/api/authorize/token' => Http::response(['access_token' => 't', 'expires_in' => 3600, 'token_type' => 'Bearer', 'scope' => '', 'request_time' => time()]),
    'www.oblio.eu/api/docs/invoice' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => ['seriesName' => 'FCT', 'number' => '0001']]),
]);
```

### `null` and `log` drivers

Set `OBLIO_DRIVER=null` in `phpunit.xml` or `.env.testing` so that no test ever reaches Oblio, or use `log` in staging to see what would be sent.
