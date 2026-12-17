🇬🇧 English | [🇷🇴 Română](../ro/webhooks.md)

# Webhooks

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [What webhooks are](#what-webhooks-are)
  - [Events](#events)
- [1. Expose an endpoint](#1-expose-an-endpoint)
- [2. Register: `POST /webhooks`](#2-register-post-webhooks)
- [List: `GET /webhooks`](#list-get-webhooks)
- [Read one: `GET /webhooks/{id}`](#read-one-get-webhooksid)
- [Delete: `DELETE /webhooks/{id}`](#delete-delete-webhooksid)
- [Artisan](#artisan)

## What webhooks are

A webhook is an HTTP `POST` request that Oblio sends to your application when something happens in the Oblio account: a stock level changes, a document is saved, updated or cancelled, a payment is recorded. The request carries a JSON payload with the event data.

Without webhooks, your application would have to ask the API periodically whether anything changed (polling, usually from a cron job). With webhooks, Oblio tells you right away:

- **real-time sync**: your application's data is updated seconds after the change in Oblio;
- **fewer API calls**: no requests spent checking for news;
- **changes made in the Oblio UI**: you also learn about invoices, notices or payments entered by hand, not only those created through the API.

In practice, with Oblio you can keep an online store's stock in sync with the warehouse, update order status when related documents are changed or cancelled, and mark an order as paid automatically once the payment is recorded.

The flow in short:

1. [expose an endpoint](#1-expose-an-endpoint) in your application;
2. [register it](#2-register-post-webhooks) for an event, with `Oblio::createWebhook()` or `php artisan oblio:webhooks:create`;
3. Oblio verifies the endpoint (the `X-Oblio-Request-Id` header);
4. from then on, each event arrives as a `POST` that you process, ideally in a queued job.

The exact payload for each event is described in the [official documentation](https://www.oblio.eu/api).

### Events

Each webhook is registered for a single event (topic), represented in the package by the `Oblio\Oblio\Enums\WebhookTopic` enum. To receive several events, register one webhook per event.

| `WebhookTopic` | Value | When it fires | Example use |
|---|---|---|---|
| `Stock` | `stock` | A product's stock changes in Oblio (receipt, sale, transfer, stocktake). | Update the product's stock in the online store. |
| `InvoiceSaveDraft` | `Invoice/SaveDraft` | An invoice is saved as a draft. | Mark the order as "being invoiced" or send it for review. |
| `ProformaSaveDraft` | `Proforma/SaveDraft` | A proforma is saved as a draft. | Prepare the quote for the customer before issuing it. |
| `NoticeSaveDraft` | `Notice/SaveDraft` | A delivery notice is saved as a draft. | Prepare the shipment. |
| `TaxReceiptSaveDraft` | `TaxReceipt/SaveDraft` | A tax receipt is saved as a draft. | Track in-progress receipts at a point of sale. |
| `InvoiceUpdate` | `Invoice/Update` | An existing invoice is changed. | Resync the local invoice and resend the updated PDF to the customer. |
| `ProformaUpdate` | `Proforma/Update` | An existing proforma is changed. | Update the quote shown in the customer's account. |
| `NoticeUpdate` | `Notice/Update` | An existing delivery notice is changed. | Update the shipment details (products, quantities). |
| `InvoiceCancel` | `Invoice/Cancel` | An invoice is cancelled. | Mark the order as uninvoiced or cancelled. |
| `ProformaCancel` | `Proforma/Cancel` | A proforma is cancelled. | Close the quote in your application. |
| `NoticeCancel` | `Notice/Cancel` | A delivery notice is cancelled. | Cancel the related shipment. |
| `TaxReceiptCancel` | `TaxReceipt/Cancel` | A tax receipt is cancelled. | Reconcile point-of-sale sales. |
| `CollectInserted` | `Collect/Inserted` | A payment is recorded against an invoice. | Mark the order as paid and trigger shipping. |

Tax receipts have no update event (`Update`): they can only be saved as a draft or cancelled.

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

Routes in `routes/api.php` do not go through CSRF protection, so nothing is needed there. If the route is in `routes/web.php`, Oblio gets a 419 (it sends no CSRF token), so the route must be excluded:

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

Paths in `except` have no leading slash and accept wildcards (`'oblio/*'`). On Laravel 12, where `preventRequestForgery()` does not exist, use `$middleware->validateCsrfTokens(except: ['oblio/webhook']);`.

Alternatively, remove the middleware on the route itself (Laravel 13):

```php
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

Route::post('/oblio/webhook', OblioWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('oblio.webhook');
```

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
use Oblio\Oblio\Enums\WebhookTopic;

Oblio::webhooks()->each(fn ($w) => dump($w->id, $w->topic, $w->endpoint));   // every company on the account

Oblio::webhooks(WebhookTopic::InvoiceUpdate);              // only one topic
Oblio::webhooks(cif: 'RO12345678');                        // only one company
```

Without a `cif`, `webhooks()` does **not** fall back to `OBLIO_CIF`: it lists the webhooks of every company on the account. The `topic` and `cif` filters are used by Oblio's official PHP SDK but are not described on [oblio.eu/api](https://www.oblio.eu/api).

## Read one: `GET /webhooks/{id}`

```php
$webhook = Oblio::webhook(7);   // WebhookData: id, cif, topic, endpoint
```

Like the filters above, this endpoint comes from Oblio's official PHP SDK, not from the public documentation.

## Delete: `DELETE /webhooks/{id}`

```php
Oblio::deleteWebhook(7);
```

## Artisan

These commands authorize with `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`:

```bash
php artisan oblio:webhooks
php artisan oblio:webhooks --topic=Invoice/Update --cif=RO12345678
php artisan oblio:webhooks:create Invoice/Update https://example.com/api/oblio/webhook --api-key=secret --cif=RO12345678
php artisan oblio:webhooks:delete 7
```
