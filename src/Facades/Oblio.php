<?php

declare(strict_types=1);

namespace Oblio\Oblio\Facades;

use Illuminate\Support\Facades\Facade;
use Oblio\Oblio\OblioInterface;
use Oblio\Oblio\OblioManager;
use Oblio\Oblio\Testing\OblioFake;

/**
 * @method static \Oblio\Oblio\Drivers\OblioDriverInterface driver(?string $name = null)
 * @method static \Oblio\Oblio\Drivers\OblioDriverInterface withToken(string|\Oblio\Oblio\Data\Responses\AccessToken $token, ?string $driver = null)
 * @method static \Oblio\Oblio\Drivers\OblioDriverInterface withCredentials(string $clientId, string $clientSecret, ?string $driver = null)
 * @method static void forgetToken(?string $clientId = null)
 * @method static string webhookVerificationResponse(\Illuminate\Http\Request $request)
 * @method static \Oblio\Oblio\Drivers\OblioDriverInterface withTokenProvider(?\Oblio\Oblio\Auth\TokenProvider $tokenProvider)
 * @method static \Oblio\Oblio\Data\Responses\AccessToken authorize(?string $clientId = null, ?string $clientSecret = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\CompanyData> companies()
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\VatRateData> vatRates(?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\ClientData> clients(array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\ProductData> products(array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\SeriesData> series(?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\LanguageData> languages(?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\ManagementData> management(?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData createInvoice(\Oblio\Oblio\Data\Requests\Invoice|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData createProforma(\Oblio\Oblio\Data\Requests\Proforma|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData createNotice(\Oblio\Oblio\Data\Requests\Notice|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData createTaxReceipt(\Oblio\Oblio\Data\Requests\TaxReceipt|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData updateInvoice(\Oblio\Oblio\Data\Requests\Invoice|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData updateProforma(\Oblio\Oblio\Data\Requests\Proforma|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData updateNotice(\Oblio\Oblio\Data\Requests\Notice|array<string, mixed> $payload)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData getDocument(\Oblio\Oblio\Enums\DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData cancelDocument(\Oblio\Oblio\Enums\DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData restoreDocument(\Oblio\Oblio\Enums\DocumentType $type, string $seriesName, int|string $number, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData deleteDocument(\Oblio\Oblio\Enums\DocumentType $type, string $seriesName, int|string $number, bool $deleteCollect = false, ?string $idempotencyKey = null, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\DocumentData collectInvoice(string $seriesName, int|string $number, \Oblio\Oblio\Data\Requests\Collect|array<string, mixed> $collect, ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\InvoiceData> listInvoices(\Oblio\Oblio\Data\Requests\InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\InvoiceData> listTaxReceipts(\Oblio\Oblio\Data\Requests\InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\InvoiceData> listProformas(\Oblio\Oblio\Data\Requests\InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\InvoiceData> listNotices(\Oblio\Oblio\Data\Requests\InvoiceListFilter|array<string, mixed> $filters = [], ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\EinvoiceStatusData sendEinvoice(string $seriesName, int|string $number, ?string $cif = null)
 * @method static string downloadEinvoice(string $seriesName, int|string $number, ?string $cif = null)
 * @method static \Illuminate\Support\Collection<int, \Oblio\Oblio\Data\Responses\WebhookData> webhooks(\Oblio\Oblio\Enums\WebhookTopic|string|null $topic = null, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\WebhookData webhook(int|string $id)
 * @method static \Oblio\Oblio\Data\Responses\WebhookData createWebhook(\Oblio\Oblio\Enums\WebhookTopic|string $topic, string $endpoint, ?string $apiKey = null, ?string $cif = null)
 * @method static \Oblio\Oblio\Data\Responses\WebhookData deleteWebhook(int|string $id)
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
