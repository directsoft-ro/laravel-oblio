[🇬🇧 English](../en/errors-and-testing.md) | 🇷🇴 Română

# Erori și testare

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Excepții](#excepții)
- [Testarea aplicației tale](#testarea-aplicației-tale)
  - [`Oblio::fake()`](#obliofake)
  - [`Http::fake()`](#httpfake)
  - [Driverele `null` și `log`](#driverele-null-și-log)

## Excepții

| Excepție | Când apare |
|---|---|
| `Oblio\Oblio\Exceptions\OblioTokenMissingException` | Un apel API nu are token: nici token explicit, nici credențiale configurate. Eroare de programare. Extinde `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioBaseUriMissingException` | `oblio.base_uri` este gol. Eroare de configurare. Extinde `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioInvalidClientIdException` | Client id-ul nu este o adresă de e-mail validă. Extinde `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioCifMissingException` | Nu s-a transmis CIF și `OBLIO_CIF` nu este setat. Se aruncă înainte de orice cerere. Este o eroare de configurare, nu de API. Extinde `UnexpectedValueException`, deci blocurile `catch` existente funcționează în continuare. |
| `Oblio\Oblio\Exceptions\OblioClientIdMissingException` | Nu s-a transmis client id și `OBLIO_CLIENT_ID` nu este setat, la cererea unui token. Extinde `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioClientSecretMissingException` | Nu s-a transmis client secret și `OBLIO_CLIENT_SECRET` nu este setat, la cererea unui token. Extinde `UnexpectedValueException`. |
| `Oblio\Oblio\Exceptions\OblioEmptyTokenException` | `withToken()` a primit un token gol. Extinde `InvalidArgumentException`. |
| `Oblio\Oblio\Exceptions\OblioException` | API-ul a răspuns cu eroare (HTTP 4xx/5xx, sau HTTP 200 cu `status` de eroare) ori conexiunea a eșuat. |

Toate excepțiile definite de pachet implementează `Oblio\Oblio\Exceptions\OblioThrowable`, deci un singur `catch` le prinde pe toate:

```php
use Oblio\Oblio\Exceptions\OblioThrowable;

try {
    Oblio::createInvoice($invoice);
} catch (OblioThrowable $e) {
    report($e);
}
```

Pentru a trata cazuri specifice:

```php
use Oblio\Oblio\Exceptions\OblioException;

try {
    $invoice = Oblio::createInvoice($invoice);
} catch (OblioException $e) {
    $e->status;              // status HTTP sau Oblio, 0 pentru erori de conexiune
    $e->getMessage();        // statusMessage de la Oblio, de ex. "Seria FCT nu exista"
    $e->response?->json();   // răspunsul complet

    if ($e->isUnauthorized()) {
        // tokenurile automate sunt deja reîmprospătate și reîncercate o dată: credențialele sunt greșite
    }

    if ($e->isRateLimited() || $e->isConnectionError()) {
        $this->release(60);   // în interiorul unui job
    }

    throw $e;
}
```

Limitele de rată și reîncercările sunt descrise în [instalare](installation.md#reîncercări-și-limite-de-rată).

## Testarea aplicației tale

### `Oblio::fake()`

Înlocuiește toate driverele (`oblio`, `log`, `null`, inclusiv instanțele din `withCredentials()` și `withToken()`) cu un singur fake în memorie. Nu se fac cereri HTTP și nu e nevoie de token. Instanțele create cu `withCredentials()` cer un token fals, pe care îl poți verifica cu `assertAuthorized()`.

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

| Metodă | |
|---|---|
| `respondWith($pathPattern, $data)` | Datele returnate pentru o cale (wildcard `*`). Când se potrivesc mai multe pattern-uri, câștigă calea exactă, apoi wildcard-ul cel mai specific, indiferent de ordinea în care au fost adăugate. Un string este returnat de `downloadEinvoice()`. |
| `assertSent($path, ?fn (array $payload, string $method): bool)` | |
| `assertNotSent($path, ?callback)` | |
| `assertNothingSent()` | |
| `assertDocumentCreated(DocumentType, ?fn (array $payload): bool)` | |
| `recorded(?$path)` | Lista brută a apelurilor. |

Căile sunt relative la API: `docs/invoice`, `docs/invoice/cancel`, `nomenclature/series`, `webhooks/7` etc.

### `Http::fake()`

Pentru a testa stratul HTTP real, simulează URL-urile Oblio:

```php
Http::fake([
    'www.oblio.eu/api/authorize/token' => Http::response(['access_token' => 't', 'expires_in' => 3600, 'token_type' => 'Bearer', 'scope' => '', 'request_time' => time()]),
    'www.oblio.eu/api/docs/invoice' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => ['seriesName' => 'FCT', 'number' => '0001']]),
]);
```

### Driverele `null` și `log`

Setează `OBLIO_DRIVER=null` în `phpunit.xml` sau `.env.testing`, ca niciun test să nu ajungă la Oblio, ori folosește `log` în staging ca să vezi ce s-ar trimite.
