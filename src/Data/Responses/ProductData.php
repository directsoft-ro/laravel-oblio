<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use Illuminate\Support\Collection;
use Oblio\Oblio\Enums\ProductType;

/**
 * A product or service (GET /nomenclature/products, or a line of a listed invoice). Services have no stock.
 */
final readonly class ProductData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $name,
        public ?string $code = null,
        public ?string $description = null,
        public ?string $measuringUnit = null,
        public ?ProductType $productType = null,
        public ?float $price = null,
        public ?float $quantity = null,
        public ?string $currency = null,
        public ?string $vatName = null,
        public ?float $vatPercentage = null,
        public bool $vatIncluded = false,
        /** @var Collection<int, StockData> */
        public Collection $stock = new Collection,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            name: Value::string($data, 'name'),
            code: Value::nullableString($data, 'code'),
            description: Value::nullableString($data, 'description'),
            measuringUnit: Value::nullableString($data, 'measuringUnit'),
            productType: ProductType::tryFrom(Value::string($data, 'productType')),
            price: Value::nullableFloat($data, 'price'),
            quantity: Value::nullableFloat($data, 'quantity'),
            currency: Value::nullableString($data, 'currency'),
            vatName: Value::nullableString($data, 'vatName'),
            vatPercentage: Value::nullableFloat($data, 'vatPercentage'),
            vatIncluded: Value::bool($data, 'vatIncluded'),
            stock: StockData::collect($data['stock'] ?? []),
            raw: $data,
        );
    }
}
