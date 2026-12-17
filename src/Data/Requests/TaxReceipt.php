<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

/**
 * Payload for POST /docs/tax_receipt (bon fiscal).
 */
final readonly class TaxReceipt extends DocumentRequest
{
    /**
     * @param  Client|array<string, mixed>  $client
     * @param  array<int, Product|Discount|array<string, mixed>>  $products
     * @param  ClientLocation|array<string, mixed>|null  $clientLocation
     * @param  int|string|null  $number  manual number; sets disableAutoSeries=1
     * @param  string|null  $noticeNumber  delivery note number (BT-16)
     * @param  string|null  $clientAccountReference  buyer accounting reference (BT-19)
     * @param  ReferenceDocument|array<string, mixed>|null  $referenceDocument
     * @param  Collect|array<string, mixed>|null  $collect
     * @param  bool|null  $spvExtern  send the e-Factura to SPV automatically
     * @param  array<int, Operation|array<string, mixed>>  $operations  how the receipt was paid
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
        public ?string $deliveryDate = null,
        public ?string $collectDate = null,
        public ReferenceDocument|array|null $referenceDocument = null,
        public Collect|array|null $collect = null,
        public ?bool $useStock = null,
        public ?bool $spvExtern = null,
        public array $operations = [],
    ) {
        //
    }
}
