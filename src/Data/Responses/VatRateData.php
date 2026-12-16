<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A VAT rate (GET /nomenclature/vat_rates).
 */
final readonly class VatRateData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $name,
        public float $percent,
        public bool $default,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            name: Value::string($data, 'name'),
            percent: Value::float($data, 'percent'),
            default: Value::bool($data, 'default'),
            raw: $data,
        );
    }
}
