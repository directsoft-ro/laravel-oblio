<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A document language (GET /nomenclature/languages).
 */
final readonly class LanguageData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $code,
        public string $name,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            code: Value::string($data, 'code'),
            name: Value::string($data, 'name'),
            raw: $data,
        );
    }
}
