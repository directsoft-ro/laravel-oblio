[🇬🇧 English](../en/webhooks.md) | 🇷🇴 Română

# Webhooks

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [1. Expune un endpoint](#1-expune-un-endpoint)
- [2. Înregistrare: `POST /webhooks`](#2-înregistrare-post-webhooks)
- [Listare: `GET /webhooks`](#listare-get-webhooks)
- [Ștergere: `DELETE /webhooks/{id}`](#ștergere-delete-webhooksid)
- [Artisan](#artisan)

Oblio apelează endpoint-ul tău când apare un eveniment (topic).

| `WebhookTopic` | Valoare |
|---|---|
| `Stock` | `stock` |
| `InvoiceSaveDraft`, `ProformaSaveDraft`, `NoticeSaveDraft`, `TaxReceiptSaveDraft` | `{Type}/SaveDraft` |
| `InvoiceUpdate`, `ProformaUpdate`, `NoticeUpdate` | `{Type}/Update` |
| `InvoiceCancel`, `ProformaCancel`, `NoticeCancel`, `TaxReceiptCancel` | `{Type}/Cancel` |
| `CollectInserted` | `Collect/Inserted` |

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

Exclude ruta din protecția CSRF dacă este în `web.php`.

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
Oblio::webhooks()->each(fn ($w) => dump($w->id, $w->topic, $w->endpoint));
```

## Ștergere: `DELETE /webhooks/{id}`

```php
Oblio::deleteWebhook(7);
```

## Artisan

Aceste comenzi se autorizează cu `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`:

```bash
php artisan oblio:webhooks
php artisan oblio:webhooks:create Invoice/Update https://example.com/api/oblio/webhook --api-key=secret --cif=RO12345678
php artisan oblio:webhooks:delete 7
```
