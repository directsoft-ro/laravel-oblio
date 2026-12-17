<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Requests\InvoiceListFilter;
use Oblio\Oblio\Data\Requests\Notice;
use Oblio\Oblio\Data\Requests\Proforma;
use Oblio\Oblio\Data\Requests\TaxReceipt;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Data\Responses\DocumentData;
use Oblio\Oblio\Data\Responses\EinvoiceStatusData;
use Oblio\Oblio\Data\Responses\WebhookData;
use Oblio\Oblio\Drivers\OblioDriverInterface;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Enums\WebhookTopic;
use Override;

class Oblio implements OblioInterface
{
    public function __construct(protected OblioManager $manager)
    {
        //
    }

    #[Override]
    public function driver(?string $name = null): OblioDriverInterface
    {
        /** @var OblioDriverInterface */
        return $this->manager->driver($name);
    }

    /**
     * A new driver instance that uses the given token. The shared instance is
     * never changed, so it is safe in long-running processes and multi-tenant
     * applications.
     */
    #[Override]
    public function withToken(string|AccessToken $token, ?string $driver = null): OblioDriverInterface
    {
        return $this->manager->fresh($driver)->withToken($token);
    }

    /**
     * A new driver instance for another Oblio account. Its tokens are requested,
     * cached (per client id) and refreshed automatically.
     */
    #[Override]
    public function withCredentials(
        string $clientId,
        string $clientSecret,
        ?string $driver = null,
    ): OblioDriverInterface {
        $instance = $this->manager->fresh($driver);

        return $instance->withTokenProvider($this->manager->tokenProvider($instance, $clientId, $clientSecret));
    }

    #[Override]
    public function withTokenProvider(?TokenProvider $tokenProvider): OblioDriverInterface
    {
        return $this->driver()->withTokenProvider($tokenProvider);
    }

    /**
     * Forget the cached token of a client id (the configured one by default),
     * e.g. after the secret was changed.
     */
    #[Override]
    public function forgetToken(?string $clientId = null): void
    {
        $this->manager->forgetToken($clientId);
    }

    /**
     * The body Oblio expects when verifying a webhook endpoint:
     * the base64 encoded value of the X-Oblio-Request-Id header.
     */
    #[Override]
    public function webhookVerificationResponse(Request $request): string
    {
        return base64_encode((string) $request->header('X-Oblio-Request-Id', ''));
    }

    #[Override]
    public function authorize(?string $clientId = null, ?string $clientSecret = null): AccessToken
    {
        return $this->driver()->authorize($clientId, $clientSecret);
    }

    #[Override]
    public function companies(): Collection
    {
        return $this->driver()->companies();
    }

    #[Override]
    public function vatRates(?string $cif = null): Collection
    {
        return $this->driver()->vatRates($cif);
    }

    #[Override]
    public function clients(array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->clients($filters, $cif);
    }

    #[Override]
    public function products(array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->products($filters, $cif);
    }

    #[Override]
    public function series(?string $cif = null): Collection
    {
        return $this->driver()->series($cif);
    }

    #[Override]
    public function languages(?string $cif = null): Collection
    {
        return $this->driver()->languages($cif);
    }

    #[Override]
    public function management(?string $cif = null): Collection
    {
        return $this->driver()->management($cif);
    }

    #[Override]
    public function createInvoice(Invoice|array $payload): DocumentData
    {
        return $this->driver()->createInvoice($payload);
    }

    #[Override]
    public function createProforma(Proforma|array $payload): DocumentData
    {
        return $this->driver()->createProforma($payload);
    }

    #[Override]
    public function createNotice(Notice|array $payload): DocumentData
    {
        return $this->driver()->createNotice($payload);
    }

    #[Override]
    public function createTaxReceipt(TaxReceipt|array $payload): DocumentData
    {
        return $this->driver()->createTaxReceipt($payload);
    }

    #[Override]
    public function updateInvoice(Invoice|array $payload): DocumentData
    {
        return $this->driver()->updateInvoice($payload);
    }

    #[Override]
    public function updateProforma(Proforma|array $payload): DocumentData
    {
        return $this->driver()->updateProforma($payload);
    }

    #[Override]
    public function updateNotice(Notice|array $payload): DocumentData
    {
        return $this->driver()->updateNotice($payload);
    }

    #[Override]
    public function getDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->driver()->getDocument($type, $seriesName, $number, $cif);
    }

    #[Override]
    public function cancelDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->driver()->cancelDocument($type, $seriesName, $number, $cif);
    }

    #[Override]
    public function restoreDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->driver()->restoreDocument($type, $seriesName, $number, $cif);
    }

    #[Override]
    public function deleteDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        bool $deleteCollect = false,
        ?string $idempotencyKey = null,
        ?string $cif = null,
    ): DocumentData {
        return $this->driver()->deleteDocument($type, $seriesName, $number, $deleteCollect, $idempotencyKey, $cif);
    }

    #[Override]
    public function collectInvoice(
        string $seriesName,
        int|string $number,
        Collect|array $collect,
        ?string $cif = null,
    ): DocumentData {
        return $this->driver()->collectInvoice($seriesName, $number, $collect, $cif);
    }

    #[Override]
    public function listInvoices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->listInvoices($filters, $cif);
    }

    #[Override]
    public function listTaxReceipts(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->listTaxReceipts($filters, $cif);
    }

    #[Override]
    public function listProformas(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->listProformas($filters, $cif);
    }

    #[Override]
    public function listNotices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->driver()->listNotices($filters, $cif);
    }

    #[Override]
    public function sendEinvoice(string $seriesName, int|string $number, ?string $cif = null): EinvoiceStatusData
    {
        return $this->driver()->sendEinvoice($seriesName, $number, $cif);
    }

    #[Override]
    public function downloadEinvoice(string $seriesName, int|string $number, ?string $cif = null): string
    {
        return $this->driver()->downloadEinvoice($seriesName, $number, $cif);
    }

    #[Override]
    public function webhooks(WebhookTopic|string|null $topic = null, ?string $cif = null): Collection
    {
        return $this->driver()->webhooks($topic, $cif);
    }

    #[Override]
    public function webhook(int|string $id): WebhookData
    {
        return $this->driver()->webhook($id);
    }

    #[Override]
    public function createWebhook(
        WebhookTopic|string $topic,
        string $endpoint,
        ?string $apiKey = null,
        ?string $cif = null,
    ): WebhookData {
        return $this->driver()->createWebhook($topic, $endpoint, $apiKey, $cif);
    }

    #[Override]
    public function deleteWebhook(int|string $id): WebhookData
    {
        return $this->driver()->deleteWebhook($id);
    }

    /**
     * Forward extra methods of custom drivers registered with extend().
     *
     * @param  array<int, mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->driver()->{$method}(...$parameters);
    }
}
