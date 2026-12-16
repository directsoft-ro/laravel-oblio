<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use Oblio\Oblio\Enums\CollectType;

/**
 * A payment collected on an invoice.
 */
final readonly class CollectData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public ?string $issueDate,
        public ?CollectType $type,
        public ?string $number,
        public float $value,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            issueDate: Value::nullableString($data, 'issueDate'),
            type: CollectType::tryFrom(Value::string($data, 'type')),
            number: Value::nullableString($data, 'number'),
            value: Value::float($data, 'value'),
            raw: $data,
        );
    }
}
