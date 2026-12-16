<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Oblio\Oblio\Enums\DiscountType;

/**
 * A discount line, applied to the product above it (or all products above with $discountAllAbove).
 */
final readonly class Discount extends RequestData
{
    public function __construct(
        public string $name,
        public float|int $discount,
        public DiscountType $discountType = DiscountType::Value,
        public ?bool $discountAllAbove = null,
    ) {
        //
    }
}
