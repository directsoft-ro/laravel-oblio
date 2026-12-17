🇬🇧 English | [🇷🇴 Română](../ro/webhooks.md)

# Webhooks

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [1. Expose an endpoint](#1-expose-an-endpoint)
- [2. Register: `POST /webhooks`](#2-register-post-webhooks)
- [List: `GET /webhooks`](#list-get-webhooks)
- [Delete: `DELETE /webhooks/{id}`](#delete-delete-webhooksid)
- [Artisan](#artisan)

Oblio calls your endpoint when a topic happens.

| `WebhookTopic` | Value |
|---|---|
| `Stock` | `stock` |
| `InvoiceSaveDraft`, `ProformaSaveDraft`, `NoticeSaveDraft`, `TaxReceiptSaveDraft` | `{Type}/SaveDraft` |
| `InvoiceUpdate`, `ProformaUpdate`, `NoticeUpdate` | `{Type}/Update` |
| `InvoiceCancel`, `ProformaCancel`, `NoticeCancel`, `TaxReceiptCancel` | `{Type}/Cancel` |
| `CollectInserted` | `Collect/Inserted` |

## 1. Expose an endpoint

When the webhook is registered, Oblio verifies the endpoint: it must answer HTTP 200 with the base64 value of the `X-Oblio-Request-Id` header. `Oblio::webhookVerificationResponse()` builds that body. If you passed an `api_key`, Oblio sends it back in `X-Api-Key`.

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

Exclude the route from CSRF protection if it is in `web.php`.

## 2. Register: `POST /webhooks`

```php
use Oblio\Oblio\Enums\WebhookTopic;

$webhook = Oblio::createWebhook(
    WebhookTopic::InvoiceUpdate,
    route('oblio.webhook'),
    apiKey: config('services.oblio.webhook_key'),
    cif: 'RO12345678',            // optional, OBLIO_CIF by default
);

$webhook->id;
```

## List: `GET /webhooks`

```php
Oblio::webhooks()->each(fn ($w) => dump($w->id, $w->topic, $w->endpoint));
```

## Delete: `DELETE /webhooks/{id}`

```php
Oblio::deleteWebhook(7);
```

## Artisan

These commands authorize with `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`:

```bash
php artisan oblio:webhooks
php artisan oblio:webhooks:create Invoice/Update https://example.com/api/oblio/webhook --api-key=secret --cif=RO12345678
php artisan oblio:webhooks:delete 7
```
