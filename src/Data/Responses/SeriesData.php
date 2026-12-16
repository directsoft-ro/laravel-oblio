<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A document series (GET /nomenclature/series).
 */
final readonly class SeriesData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $type,
        public string $name,
        public string $start,
        public string $next,
        public bool $default,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            type: Value::string($data, 'type'),
            name: Value::string($data, 'name'),
            start: Value::string($data, 'start'),
            next: Value::string($data, 'next'),
            default: Value::bool($data, 'default'),
            raw: $data,
        );
    }
}
