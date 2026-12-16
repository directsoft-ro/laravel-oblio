<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A warehouse and its work point (GET /nomenclature/management).
 */
final readonly class ManagementData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $management,
        public string $workStation,
        public string $managementType,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            management: Value::string($data, 'management'),
            workStation: Value::string($data, 'workStation'),
            managementType: Value::string($data, 'managementType'),
            raw: $data,
        );
    }
}
