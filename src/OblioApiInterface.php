<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Support\Collection;
use Oblio\Oblio\Data\Requests\Collect;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Requests\InvoiceListFilter;
use Oblio\Oblio\Data\Requests\Notice;
use Oblio\Oblio\Data\Requests\Proforma;
use Oblio\Oblio\Data\Requests\TaxReceipt;
use Oblio\Oblio\Data\Responses\AccessToken;
use Oblio\Oblio\Data\Responses\ClientData;
use Oblio\Oblio\Data\Responses\CompanyData;
use Oblio\Oblio\Data\Responses\DocumentData;
use Oblio\Oblio\Data\Responses\EinvoiceStatusData;
use Oblio\Oblio\Data\Responses\InvoiceData;
use Oblio\Oblio\Data\Responses\LanguageData;
use Oblio\Oblio\Data\Responses\ManagementData;
use Oblio\Oblio\Data\Responses\ProductData;
use Oblio\Oblio\Data\Responses\SeriesData;
use Oblio\Oblio\Data\Responses\VatRateData;
use Oblio\Oblio\Data\Responses\WebhookData;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Enums\WebhookTopic;

/**
 * The Oblio API endpoints, shared by drivers and by OblioInterface.
 */
interface OblioApiInterface
{
    public function authorize(?string $clientId = null, ?string $clientSecret = null): AccessToken;

    /**
     * @return Collection<int, CompanyData>
     */
    public function companies(): Collection;

    /**
     * @return Collection<int, VatRateData>
     */
    public function vatRates(?string $cif = null): Collection;

    /**
     * @param  array<string, mixed>  $filters  name, clientCif, offset
     * @return Collection<int, ClientData>
     */
    public function clients(array $filters = [], ?string $cif = null): Collection;

    /**
     * @param  array<string, mixed>  $filters  name, code, management, workStation, includeUnsalable, offset
     * @return Collection<int, ProductData>
     */
    public function products(array $filters = [], ?string $cif = null): Collection;

    /**
     * @return Collection<int, SeriesData>
     */
    public function series(?string $cif = null): Collection;

    /**
     * @return Collection<int, LanguageData>
     */
    public function languages(?string $cif = null): Collection;

    /**
     * @return Collection<int, ManagementData>
     */
    public function management(?string $cif = null): Collection;

    /**
     * @param  Invoice|array<string, mixed>  $payload
     */
    public function createInvoice(Invoice|array $payload): DocumentData;

    /**
     * @param  Proforma|array<string, mixed>  $payload
     */
    public function createProforma(Proforma|array $payload): DocumentData;

    /**
     * @param  Notice|array<string, mixed>  $payload
     */
    public function createNotice(Notice|array $payload): DocumentData;

    /**
     * @param  TaxReceipt|array<string, mixed>  $payload
     */
    public function createTaxReceipt(TaxReceipt|array $payload): DocumentData;

    /**
     * Edit an existing invoice, found by the seriesName and number in the payload.
     *
     * @param  Invoice|array<string, mixed>  $payload
     */
    public function updateInvoice(Invoice|array $payload): DocumentData;

    /**
     * Edit an existing proforma, found by the seriesName and number in the payload.
     *
     * @param  Proforma|array<string, mixed>  $payload
     */
    public function updateProforma(Proforma|array $payload): DocumentData;

    /**
     * Edit an existing notice, found by the seriesName and number in the payload.
     *
     * @param  Notice|array<string, mixed>  $payload
     */
    public function updateNotice(Notice|array $payload): DocumentData;

    public function getDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData;

    public function cancelDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData;

    public function restoreDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData;

    public function deleteDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        bool $deleteCollect = false,
        ?string $idempotencyKey = null,
        ?string $cif = null,
    ): DocumentData;

    /**
     * @param  Collect|array<string, mixed>  $collect
     */
    public function collectInvoice(
        string $seriesName,
        int|string $number,
        Collect|array $collect,
        ?string $cif = null,
    ): DocumentData;

    /**
     * @param  InvoiceListFilter|array<string, mixed>  $filters
     * @return Collection<int, InvoiceData>
     */
    public function listInvoices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection;

    /**
     * @param  InvoiceListFilter|array<string, mixed>  $filters
     * @return Collection<int, InvoiceData>
     */
    public function listTaxReceipts(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection;

    /**
     * @param  InvoiceListFilter|array<string, mixed>  $filters
     * @return Collection<int, InvoiceData>
     */
    public function listProformas(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection;

    /**
     * @param  InvoiceListFilter|array<string, mixed>  $filters
     * @return Collection<int, InvoiceData>
     */
    public function listNotices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection;

    public function sendEinvoice(string $seriesName, int|string $number, ?string $cif = null): EinvoiceStatusData;

    /**
     * Download the SPV archive and return its raw contents.
     */
    public function downloadEinvoice(string $seriesName, int|string $number, ?string $cif = null): string;

    /**
     * List the registered webhooks, optionally only those of a topic and/or a company.
     * Without a CIF, the webhooks of every company on the account are listed.
     *
     * @return Collection<int, WebhookData>
     */
    public function webhooks(WebhookTopic|string|null $topic = null, ?string $cif = null): Collection;

    public function webhook(int|string $id): WebhookData;

    public function createWebhook(
        WebhookTopic|string $topic,
        string $endpoint,
        ?string $apiKey = null,
        ?string $cif = null,
    ): WebhookData;

    public function deleteWebhook(int|string $id): WebhookData;
}
