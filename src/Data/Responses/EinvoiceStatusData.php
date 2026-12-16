<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use Oblio\Oblio\Enums\EinvoiceStatus;

/**
 * The e-Factura (SPV) status of an invoice.
 */
final readonly class EinvoiceStatusData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $text,
        public bool $sent,
        public int $code,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            text: Value::string($data, 'text'),
            sent: Value::bool($data, 'sent'),
            code: Value::nullableInt($data, 'code') ?? EinvoiceStatus::NotSent->value,
            raw: $data,
        );
    }

    /**
     * The status as an enum; unknown codes map to NotSent.
     */
    public function status(): EinvoiceStatus
    {
        return EinvoiceStatus::tryFrom($this->code) ?? EinvoiceStatus::NotSent;
    }

    public function isSent(): bool
    {
        return $this->status() === EinvoiceStatus::Sent;
    }

    public function isProcessing(): bool
    {
        return $this->status() === EinvoiceStatus::Processing;
    }

    public function hasErrors(): bool
    {
        return $this->status() === EinvoiceStatus::HasErrors;
    }
}
