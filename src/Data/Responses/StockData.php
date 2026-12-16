<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * Stock of a product in one warehouse.
 */
final readonly class StockData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $workStation,
        public string $management,
        public float $quantity,
        public float $price,
        public ?string $currency = null,
        public ?string $vatName = null,
        public ?float $vatPercentage = null,
        public bool $vatIncluded = false,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            workStation: Value::string($data, 'workStation'),
            management: Value::string($data, 'management'),
            quantity: Value::float($data, 'quantity'),
            price: Value::float($data, 'price'),
            currency: Value::nullableString($data, 'currency'),
            vatName: Value::nullableString($data, 'vatName'),
            vatPercentage: Value::nullableFloat($data, 'vatPercentage'),
            vatIncluded: Value::bool($data, 'vatIncluded'),
            raw: $data,
        );
    }
}
