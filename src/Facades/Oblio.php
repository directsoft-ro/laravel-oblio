<?php

declare(strict_types=1);

namespace Oblio\Oblio\Facades;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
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
use Oblio\Oblio\Drivers\OblioDriverInterface;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Enums\WebhookTopic;
use Oblio\Oblio\OblioInterface;
use Oblio\Oblio\OblioManager;
use Oblio\Oblio\Testing\OblioFake;

/**
 * @method static OblioDriverInterface driver(?string $name = null)
 * @method static OblioDriverInterface withToken(string|AccessToken $token, ?string $driver = null)
 * @method static OblioDriverInterface withCredentials(string $clientId, string $clientSecret, ?string $driver = null)
 * @method static void forgetToken(?string $clientId = null)
 * @method static string webhookVerificationResponse(Request $request)
 * @method static OblioDriverInterface withTokenProvider(?TokenProvider $tokenProvider)
 * @method static AccessToken authorize(?string $clientId = null, ?string $clientSecret = null)
 * @method static Collection<int, CompanyData> companies()
 * @method static Collection<int, VatRateData> vatRates(?string $cif = null)
 * @method static Collection<int, ClientData> clients(array<string, mixed> $filters = [], ?string $cif = null)
 * @method static Collection<int, ProductData> products(array<string, mixed> $filters = [], ?string $cif = null)
 * @method static Collection<int, SeriesData> series(?string $cif = null)
 * @method static Collection<int, LanguageData> languages(?string $cif = null)
 * @method static Collection<int, ManagementData> management(?string $cif = null)
 * @method static DocumentData createInvoice(Invoice|array<string, mixed> $payload)
 * @method static DocumentData createProforma(Proforma|array<string, mixed> $payload)
 * @method static DocumentData createNotice(Notice|array<string, mixed> $payload)
 * @method static DocumentData createTaxReceipt(TaxReceipt|array<string, mixed> $payload)
 * @method static DocumentData updateInvoice(Invoice|array<string, mixed> $payload)
 * @method static DocumentData updateProforma(Proforma|array<string, mixed> $payload)
 * @method static DocumentData updateNotice(Notice|array<string, mixed> $payload)
 * @method static DocumentData getDocument(DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static DocumentData cancelDocument(DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static DocumentData restoreDocument(DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static DocumentData deleteDocument(DocumentType $type, string $seriesName, int|string $number, bool $deleteCollect = false, ?string $idempotencyKey = null, ?string $cif = null)
 * @method static DocumentData collectInvoice(string $seriesName, int|string $number, Collect|array<string, mixed> $collect, ?string $cif = null)
 * @method static Collection<int, InvoiceData> listInvoices(InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static Collection<int, InvoiceData> listTaxReceipts(InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static Collection<int, InvoiceData> listProformas(InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static Collection<int, InvoiceData> listNotices(InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static EinvoiceStatusData sendEinvoice(string $seriesName, int|string $number, ?string $cif = null)
 * @method static string downloadEinvoice(string $seriesName, int|string $number, ?string $cif = null)
 * @method static Collection<int, WebhookData> webhooks(WebhookTopic|string|null $topic = null, ?string $cif = null)
 * @method static WebhookData webhook(int|string $id)
 * @method static WebhookData createWebhook(WebhookTopic|string $topic, string $endpoint, ?string $apiKey = null, ?string $cif = null)
 * @method static WebhookData deleteWebhook(int|string $id)
 *
 * @see OblioInterface
 */
class Oblio extends Facade
{
    /**
     * Swap every driver ("oblio", "log", "null") for an in-memory fake that records requests.
     *
     * @param  array<string, array<array-key, mixed>|string>  $responses  path pattern => response data
     */
    public static function fake(array $responses = []): OblioFake
    {
        $app = static::getFacadeApplication();
        $config = $app->make('config');

        $fake = new OblioFake($config, $responses);

        $manager = $app->make(OblioManager::class);
        foreach (['fake', 'oblio', 'log', 'null'] as $driver) {
            $manager->extend($driver, fn (): OblioFake => $fake);
        }
        $manager->forgetDrivers();

        $config->set('oblio.driver', 'fake');

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return \Oblio\Oblio\Oblio::class;
    }
}
