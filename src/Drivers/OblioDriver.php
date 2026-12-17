<?php

declare(strict_types=1);

namespace Oblio\Oblio\Drivers;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Oblio\Oblio\Auth\TokenProvider;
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
use Oblio\Oblio\Exceptions\OblioCifMissingException;
use Oblio\Oblio\Exceptions\OblioClientIdMissingException;
use Oblio\Oblio\Exceptions\OblioClientSecretMissingException;
use Oblio\Oblio\Exceptions\OblioEmptyTokenException;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Exceptions\OblioInvalidClientIdException;
use Oblio\Oblio\Transport\Transport;
use Override;

/**
 * The Oblio API client: one method per endpoint. How requests travel is
 * decided by the Transport (HTTP, log, null or fake).
 */
class OblioDriver implements OblioDriverInterface
{
    protected ?string $bearerToken = null;

    protected ?TokenProvider $tokenProvider = null;

    /**
     * @param  bool  $requireCif  when false, a missing CIF is sent as an empty string instead of throwing
     */
    public function __construct(
        protected Transport $transport,
        protected Repository $config,
        protected bool $requireCif = true,
    ) {
        //
    }

    public function transport(): Transport
    {
        return $this->transport;
    }

    #[Override]
    public function withToken(string|AccessToken $token): static
    {
        $token = $token instanceof AccessToken ? $token->access_token : $token;

        if (trim($token) === '') {
            throw new OblioEmptyTokenException('The bearer token must not be empty.');
        }

        $clone = clone $this;
        $clone->bearerToken = $token;

        return $clone;
    }

    #[Override]
    public function withTokenProvider(?TokenProvider $tokenProvider): static
    {
        $clone = clone $this;
        $clone->tokenProvider = $tokenProvider;

        return $clone;
    }

    #[Override]
    public function authorize(?string $clientId = null, ?string $clientSecret = null): AccessToken
    {
        $credentials = [
            'client_id' => $clientId ?? $this->config->get('oblio.client_id'),
            'client_secret' => $clientSecret ?? $this->config->get('oblio.client_secret'),
        ];

        if (! is_string($credentials['client_id']) || $credentials['client_id'] === '') {
            throw new OblioClientIdMissingException(
                'The client id is missing. Set OBLIO_CLIENT_ID or pass it to authorize() / withCredentials().',
            );
        }

        if (filter_var($credentials['client_id'], FILTER_VALIDATE_EMAIL) === false) {
            throw new OblioInvalidClientIdException('The client id must be a valid email address.');
        }

        if (! is_string($credentials['client_secret']) || $credentials['client_secret'] === '') {
            throw new OblioClientSecretMissingException(
                'The client secret is missing. Set OBLIO_CLIENT_SECRET or pass it to authorize() / withCredentials().',
            );
        }

        return AccessToken::fromArray($this->transport->authorize($credentials));
    }

    #[Override]
    public function companies(): Collection
    {
        return CompanyData::collect(
            $this->send('GET', 'nomenclature/companies'),
        );
    }

    #[Override]
    public function vatRates(?string $cif = null): Collection
    {
        return VatRateData::collect($this->nomenclature('vat_rates', $cif));
    }

    #[Override]
    public function clients(array $filters = [], ?string $cif = null): Collection
    {
        return ClientData::collect($this->nomenclature('clients', $cif, $filters));
    }

    #[Override]
    public function products(array $filters = [], ?string $cif = null): Collection
    {
        return ProductData::collect($this->nomenclature('products', $cif, $filters));
    }

    #[Override]
    public function series(?string $cif = null): Collection
    {
        return SeriesData::collect($this->nomenclature('series', $cif));
    }

    #[Override]
    public function languages(?string $cif = null): Collection
    {
        return LanguageData::collect($this->nomenclature('languages', $cif));
    }

    #[Override]
    public function management(?string $cif = null): Collection
    {
        return ManagementData::collect($this->nomenclature('management', $cif));
    }

    #[Override]
    public function createInvoice(Invoice|array $payload): DocumentData
    {
        return $this->createDocument(DocumentType::Invoice, $payload);
    }

    #[Override]
    public function createProforma(Proforma|array $payload): DocumentData
    {
        return $this->createDocument(DocumentType::Proforma, $payload);
    }

    #[Override]
    public function createNotice(Notice|array $payload): DocumentData
    {
        return $this->createDocument(DocumentType::Notice, $payload);
    }

    #[Override]
    public function createTaxReceipt(TaxReceipt|array $payload): DocumentData
    {
        return $this->createDocument(DocumentType::TaxReceipt, $payload);
    }

    #[Override]
    public function updateInvoice(Invoice|array $payload): DocumentData
    {
        return $this->updateDocument(DocumentType::Invoice, $payload);
    }

    #[Override]
    public function updateProforma(Proforma|array $payload): DocumentData
    {
        return $this->updateDocument(DocumentType::Proforma, $payload);
    }

    #[Override]
    public function updateNotice(Notice|array $payload): DocumentData
    {
        return $this->updateDocument(DocumentType::Notice, $payload);
    }

    #[Override]
    public function getDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->document('GET', 'docs/'.$type->value, $seriesName, $number, $cif);
    }

    #[Override]
    public function cancelDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->document('PUT', 'docs/'.$type->value.'/cancel', $seriesName, $number, $cif);
    }

    #[Override]
    public function restoreDocument(
        DocumentType $type,
        string $seriesName,
        int|string $number,
        ?string $cif = null,
    ): DocumentData {
        return $this->document('PUT', 'docs/'.$type->value.'/restore', $seriesName, $number, $cif);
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
        $extra = array_filter([
            'deleteCollect' => $deleteCollect ? 1 : null,
            'idempotencyKey' => $idempotencyKey,
        ], fn (mixed $value): bool => $value !== null);

        return $this->document('DELETE', 'docs/'.$type->value, $seriesName, $number, $cif, $extra);
    }

    #[Override]
    public function collectInvoice(
        string $seriesName,
        int|string $number,
        Collect|array $collect,
        ?string $cif = null,
    ): DocumentData {
        return $this->document('PUT', 'docs/invoice/collect', $seriesName, $number, $cif, [
            'collect' => $collect instanceof Collect ? $collect->toArray() : $collect,
        ]);
    }

    #[Override]
    public function listInvoices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->listDocuments(DocumentType::Invoice, $filters, $cif);
    }

    #[Override]
    public function listTaxReceipts(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->listDocuments(DocumentType::TaxReceipt, $filters, $cif);
    }

    #[Override]
    public function listProformas(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->listDocuments(DocumentType::Proforma, $filters, $cif);
    }

    #[Override]
    public function listNotices(InvoiceListFilter|array $filters = [], ?string $cif = null): Collection
    {
        return $this->listDocuments(DocumentType::Notice, $filters, $cif);
    }

    #[Override]
    public function sendEinvoice(string $seriesName, int|string $number, ?string $cif = null): EinvoiceStatusData
    {
        return EinvoiceStatusData::fromArray(
            $this->send(
                'POST',
                'docs/einvoice',
                $this->documentKey($seriesName, $number, $cif),
                asJson: false,
            ),
        );
    }

    #[Override]
    public function downloadEinvoice(string $seriesName, int|string $number, ?string $cif = null): string
    {
        return $this->download('docs/einvoice', $this->documentKey($seriesName, $number, $cif));
    }

    #[Override]
    public function webhooks(WebhookTopic|string|null $topic = null, ?string $cif = null): Collection
    {
        $filters = array_filter([
            'topic' => $topic instanceof WebhookTopic ? $topic->value : $topic,
            'cif' => $cif,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        return WebhookData::collect($this->send('GET', 'webhooks', $filters));
    }

    #[Override]
    public function webhook(int|string $id): WebhookData
    {
        return WebhookData::fromArray($this->send('GET', 'webhooks/'.$id));
    }

    #[Override]
    public function createWebhook(
        WebhookTopic|string $topic,
        string $endpoint,
        ?string $apiKey = null,
        ?string $cif = null,
    ): WebhookData {
        $payload = array_filter([
            'cif' => $this->cif($cif),
            'topic' => $topic instanceof WebhookTopic ? $topic->value : $topic,
            'endpoint' => $endpoint,
            'api_key' => $apiKey,
        ], fn (?string $value): bool => $value !== null);

        return WebhookData::fromArray($this->send('POST', 'webhooks', $payload));
    }

    #[Override]
    public function deleteWebhook(int|string $id): WebhookData
    {
        return WebhookData::fromArray($this->send('DELETE', 'webhooks/'.$id, asJson: false));
    }

    /**
     * Send a request through the transport and return the "data" part of the Oblio envelope.
     *
     * @param  array<string, mixed>  $payload
     * @return array<array-key, mixed>
     */
    protected function send(string $method, string $path, array $payload = [], bool $asJson = true): array
    {
        $data = $this->withAuthentication(
            fn (?string $token): array => $this->transport->send($method, $path, $payload, $asJson, $token),
        )['data'] ?? [];

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function download(string $path, array $query): string
    {
        return $this->withAuthentication(
            fn (?string $token): string => $this->transport->download($path, $query, $token),
        );
    }

    /**
     * Run a request with the explicit token or, when none is set, with a token from
     * the provider. A provider token rejected with 401 is refreshed and retried once.
     *
     * @template T
     *
     * @param  Closure(?string): T  $request
     * @return T
     */
    protected function withAuthentication(Closure $request): mixed
    {
        if ($this->bearerToken !== null && $this->bearerToken !== '') {
            return $request($this->bearerToken);
        }

        if (! $this->tokenProvider instanceof TokenProvider) {
            return $request(null);
        }

        $token = $this->tokenProvider->token();

        try {
            return $request($token);
        } catch (OblioException $exception) {
            if (! $exception->isUnauthorized()) {
                throw $exception;
            }

            return $request($this->tokenProvider->refresh($token));
        }
    }

    /**
     * GET a company nomenclature (VAT rates, clients, products, series, ...).
     *
     * @param  array<string, mixed>  $filters
     * @return array<array-key, mixed>
     */
    protected function nomenclature(string $name, ?string $cif, array $filters = []): array
    {
        return $this->send('GET', 'nomenclature/'.$name, [
            'cif' => $this->cif($cif),
            ...$filters,
        ]);
    }

    /**
     * @param  Arrayable<string, mixed>|array<string, mixed>  $payload
     */
    protected function createDocument(DocumentType $type, Arrayable|array $payload): DocumentData
    {
        $payload = $payload instanceof Arrayable ? $payload->toArray() : $payload;
        $payload['cif'] ??= $this->cif(null);

        return DocumentData::fromArray($this->send('POST', 'docs/'.$type->value, $payload));
    }

    /**
     * PUT the whole document as JSON. Oblio finds it by seriesName and number.
     *
     * @param  Arrayable<string, mixed>|array<string, mixed>  $payload
     */
    protected function updateDocument(DocumentType $type, Arrayable|array $payload): DocumentData
    {
        $payload = $payload instanceof Arrayable ? $payload->toArray() : $payload;
        $payload['cif'] ??= $this->cif(null);

        // The number identifies the document here; it is not a manual number for a new one.
        unset($payload['disableAutoSeries']);

        return DocumentData::fromArray($this->send('PUT', 'docs/'.$type->value, $payload));
    }

    /**
     * @param  InvoiceListFilter|array<string, mixed>  $filters
     * @return Collection<int, InvoiceData>
     */
    protected function listDocuments(DocumentType $type, InvoiceListFilter|array $filters, ?string $cif): Collection
    {
        $filters = $filters instanceof InvoiceListFilter ? $filters->toArray() : $filters;

        return InvoiceData::collect(
            $this->send('GET', 'docs/'.$type->value.'/list', [
                'cif' => $this->cif($cif),
                ...$filters,
            ]),
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function document(
        string $method,
        string $path,
        string $seriesName,
        int|string $number,
        ?string $cif,
        array $extra = [],
    ): DocumentData {
        $payload = [...$this->documentKey($seriesName, $number, $cif), ...$extra];

        return DocumentData::fromArray($this->send($method, $path, $payload, asJson: false));
    }

    /**
     * @return array<string, string>
     */
    protected function documentKey(string $seriesName, int|string $number, ?string $cif): array
    {
        return [
            'cif' => $this->cif($cif),
            'seriesName' => $seriesName,
            'number' => (string) $number,
        ];
    }

    protected function cif(?string $cif): string
    {
        $cif ??= $this->config->get('oblio.cif');

        if ((! is_string($cif) || $cif === '') && ! $this->requireCif) {
            return '';
        }

        if (! is_string($cif) || $cif === '') {
            throw new OblioCifMissingException(
                'The company CIF is missing. Pass it explicitly or set OBLIO_CIF.',
            );
        }

        return $cif;
    }
}
