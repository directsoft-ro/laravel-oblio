[🇬🇧 English](../en/webhooks.md) | 🇷🇴 Română

# Webhooks

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Ce sunt webhook-urile](#ce-sunt-webhook-urile)
  - [Evenimente](#evenimente)
- [1. Expune un endpoint](#1-expune-un-endpoint)
- [2. Înregistrare: `POST /webhooks`](#2-înregistrare-post-webhooks)
- [Listare: `GET /webhooks`](#listare-get-webhooks)
- [Citire: `GET /webhooks/{id}`](#citire-get-webhooksid)
- [Ștergere: `DELETE /webhooks/{id}`](#ștergere-delete-webhooksid)
- [Artisan](#artisan)

## Ce sunt webhook-urile

Un webhook este un apel HTTP `POST` pe care Oblio îl face către aplicația ta atunci când se întâmplă ceva în contul Oblio: se modifică un stoc, se salvează, se modifică sau se anulează un document, se înregistrează o încasare. Cererea conține un payload JSON cu datele evenimentului.

Fără webhook-uri, aplicația ar trebui să întrebe periodic API-ul dacă s-a schimbat ceva (polling, de obicei dintr-un cron). Cu webhook-uri, Oblio te anunță el, imediat:

- **sincronizare în timp real**: datele din aplicația ta sunt actualizate la câteva secunde după modificarea din Oblio;
- **mai puține apeluri API**: nu mai consumi cereri ca să verifici dacă există noutăți;
- **modificări făcute din interfața Oblio**: afli și de facturile, avizele sau încasările introduse manual de contabil, nu doar de cele create prin API.

În practică, cu Oblio poți ține stocul unui magazin online sincronizat cu gestiunea, poți actualiza starea comenzilor când documentele asociate sunt modificate sau anulate și poți marca automat o comandă ca plătită când se înregistrează încasarea.

Fluxul pe scurt:

1. [expui un endpoint](#1-expune-un-endpoint) în aplicația ta;
2. îl [înregistrezi](#2-înregistrare-post-webhooks) pentru un eveniment, cu `Oblio::createWebhook()` sau `php artisan oblio:webhooks:create`;
3. Oblio verifică endpoint-ul (headerul `X-Oblio-Request-Id`);
4. de acum, la fiecare eveniment primești un `POST` pe care îl procesezi, ideal într-un job în coadă.

Structura exactă a payload-ului pentru fiecare eveniment este descrisă în [documentația oficială](https://www.oblio.eu/api).

### Evenimente

Fiecare webhook este înregistrat pentru un singur eveniment (topic), reprezentat în pachet de enum-ul `Oblio\Oblio\Enums\WebhookTopic`. Ca să primești mai multe evenimente, înregistrezi câte un webhook pentru fiecare.

| `WebhookTopic` | Valoare | Când se declanșează | Exemplu de utilizare |
|---|---|---|---|
| `Stock` | `stock` | Se modifică stocul unui produs în Oblio (intrare, vânzare, transfer, inventar). | Actualizezi stocul produsului în magazinul online. |
| `InvoiceSaveDraft` | `Invoice/SaveDraft` | O factură este salvată ca ciornă. | Marchezi comanda ca „în curs de facturare” sau o trimiți la verificare. |
| `ProformaSaveDraft` | `Proforma/SaveDraft` | O proformă este salvată ca ciornă. | Pregătești oferta pentru client înainte de emitere. |
| `NoticeSaveDraft` | `Notice/SaveDraft` | Un aviz de însoțire este salvat ca ciornă. | Pregătești livrarea mărfii. |
| `TaxReceiptSaveDraft` | `TaxReceipt/SaveDraft` | Un bon fiscal este salvat ca ciornă. | Urmărești bonurile în lucru dintr-un punct de vânzare. |
| `InvoiceUpdate` | `Invoice/Update` | O factură existentă este modificată. | Resincronizezi factura locală și retrimiți PDF-ul actualizat clientului. |
| `ProformaUpdate` | `Proforma/Update` | O proformă existentă este modificată. | Actualizezi oferta afișată în contul clientului. |
| `NoticeUpdate` | `Notice/Update` | Un aviz existent este modificat. | Actualizezi datele livrării (produse, cantități). |
| `InvoiceCancel` | `Invoice/Cancel` | O factură este anulată. | Marchezi comanda ca nefacturată sau anulată. |
| `ProformaCancel` | `Proforma/Cancel` | O proformă este anulată. | Închizi oferta în aplicație. |
| `NoticeCancel` | `Notice/Cancel` | Un aviz este anulat. | Anulezi livrarea asociată. |
| `TaxReceiptCancel` | `TaxReceipt/Cancel` | Un bon fiscal este anulat. | Reconciliezi vânzările din punctul de vânzare. |
| `CollectInserted` | `Collect/Inserted` | Se înregistrează o încasare pe o factură. | Marchezi comanda ca plătită și declanșezi expedierea. |

Bonurile fiscale nu au eveniment de modificare (`Update`): ele pot fi doar salvate ca ciornă sau anulate.

## 1. Expune un endpoint

La înregistrarea webhook-ului, Oblio verifică endpoint-ul: acesta trebuie să răspundă cu HTTP 200 și cu valoarea base64 a headerului `X-Oblio-Request-Id`. `Oblio::webhookVerificationResponse()` construiește acest corp. Dacă ai transmis un `api_key`, Oblio îl trimite înapoi în `X-Api-Key`.

```php
// routes/api.php
Route::post('/oblio/webhook', OblioWebhookController::class)->name('oblio.webhook');
```

```php
use Illuminate\Http\Request;
use Oblio\Oblio\Facades\Oblio;

class OblioWebhookController
{
    public function __invoke(Request $request)
    {
        abort_unless(hash_equals((string) config('services.oblio.webhook_key'), (string) $request->header('X-Api-Key')), 403);

        if ($request->isJson() && $request->json()->count() > 0) {
            ProcessOblioWebhook::dispatch($request->json()->all());
        }

        return response(Oblio::webhookVerificationResponse($request));
    }
}
```

Rutele din `routes/api.php` nu trec prin protecția CSRF, deci acolo nu trebuie făcut nimic. Dacă ruta este în `routes/web.php`, Oblio primește 419 (nu trimite token CSRF), așa că ruta trebuie exclusă:

```php
// routes/web.php
Route::post('/oblio/webhook', OblioWebhookController::class)->name('oblio.webhook');
```

```php
// bootstrap/app.php
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->preventRequestForgery(except: [
        'oblio/webhook',
    ]);
})
```

Căile din `except` se scriu fără slash inițial și acceptă wildcard (`'oblio/*'`). În Laravel 12, unde `preventRequestForgery()` nu există, folosește `$middleware->validateCsrfTokens(except: ['oblio/webhook']);`.

Alternativ, poți scoate middleware-ul direct de pe rută (Laravel 13):

```php
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

Route::post('/oblio/webhook', OblioWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('oblio.webhook');
```

## 2. Înregistrare: `POST /webhooks`

```php
use Oblio\Oblio\Enums\WebhookTopic;

$webhook = Oblio::createWebhook(
    WebhookTopic::InvoiceUpdate,
    route('oblio.webhook'),
    apiKey: config('services.oblio.webhook_key'),
    cif: 'RO12345678',            // opțional, implicit OBLIO_CIF
);

$webhook->id;
```

## Listare: `GET /webhooks`

```php
use Oblio\Oblio\Enums\WebhookTopic;

Oblio::webhooks()->each(fn ($w) => dump($w->id, $w->topic, $w->endpoint));   // toate firmele din cont

Oblio::webhooks(WebhookTopic::InvoiceUpdate);              // doar un eveniment
Oblio::webhooks(cif: 'RO12345678');                        // doar o firmă
```

Fără `cif`, `webhooks()` **nu** folosește `OBLIO_CIF`: listează webhook-urile tuturor firmelor din cont. Filtrele `topic` și `cif` sunt folosite de SDK-ul PHP oficial Oblio, dar nu sunt descrise pe [oblio.eu/api](https://www.oblio.eu/api).

## Citire: `GET /webhooks/{id}`

```php
$webhook = Oblio::webhook(7);   // WebhookData: id, cif, topic, endpoint
```

La fel ca filtrele de mai sus, endpoint-ul vine din SDK-ul PHP oficial Oblio, nu din documentația publică.

## Ștergere: `DELETE /webhooks/{id}`

```php
Oblio::deleteWebhook(7);
```

## Artisan

Aceste comenzi se autorizează cu `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`:

```bash
php artisan oblio:webhooks
php artisan oblio:webhooks --topic=Invoice/Update --cif=RO12345678
php artisan oblio:webhooks:create Invoice/Update https://example.com/api/oblio/webhook --api-key=secret --cif=RO12345678
php artisan oblio:webhooks:delete 7
```
