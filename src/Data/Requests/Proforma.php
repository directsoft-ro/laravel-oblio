<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

/**
 * Payload for POST /docs/proforma.
 */
final readonly class Proforma extends DocumentRequest
{
    /**
     * @param  Client|array<string, mixed>  $client
     * @param  array<int, Product|Discount|array<string, mixed>>  $products
     * @param  ClientLocation|array<string, mixed>|null  $clientLocation
     * @param  int|string|null  $number  manual number; sets disableAutoSeries=1
     * @param  string|null  $noticeNumber  delivery note number (BT-16)
     * @param  string|null  $clientAccountReference  buyer accounting reference (BT-19)
     */
    public function __construct(
        public string $cif,
        public string $seriesName,
        public Client|array $client,
        public array $products = [],
        public ClientLocation|array|null $clientLocation = null,
        public ?string $issueDate = null,
        public ?string $dueDate = null,
        public int|string|null $number = null,
        public ?string $language = null,
        public ?int $precision = null,
        public ?string $currency = null,
        public float|string|null $exchangeRate = null,
        public ?string $issuerName = null,
        public int|string|null $issuerId = null,
        public ?string $deputyName = null,
        public ?string $deputyIdentityCard = null,
        public ?string $deputyAuto = null,
        public ?string $salesAgent = null,
        public ?string $mentions = null,
        public ?string $internalNote = null,
        public ?string $workStation = null,
        public ?bool $sendEmail = null,
        public ?string $orderNumber = null,
        public ?string $contractNumber = null,
        public ?string $contractNumberDate = null,
        public ?string $receptionNotice = null,
        public ?string $projectNumber = null,
        public ?string $buyerIdentifier = null,
        public ?string $clientAccountReference = null,
        public ?string $idempotencyKey = null,
        public ?string $noticeNumber = null,
    ) {
        //
    }
}
