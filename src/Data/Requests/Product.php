<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Oblio\Oblio\Enums\ProductType;

final readonly class Product extends RequestData
{
    /**
     * @param  float|int  $quantity  negative for partial credit notes
     */
    public function __construct(
        public string $name,
        public float|int|string $price,
        public float|int $quantity = 1,
        public ?string $code = null,
        public ?string $codeClient = null,
        public ?string $codeEAN = null,
        public ?string $description = null,
        public ?string $measuringUnit = null,
        public ?string $currency = null,
        public float|string|null $exchangeRate = null,
        public ?string $vatName = null,
        public float|int|null $vatPercentage = null,
        public ?bool $vatIncluded = null,
        public ?string $management = null,
        public ?ProductType $productType = null,
        public ?string $nameTranslation = null,
        public ?string $measuringUnitTranslation = null,
        public ?bool $save = null,
    ) {
        //
    }
}
