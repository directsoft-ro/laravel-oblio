<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use Illuminate\Support\Collection;

/**
 * A document reference returned by create, get, cancel, restore, delete and collect.
 */
final readonly class DocumentData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $seriesName,
        public string $number,
        public ?string $link = null,
        public ?string $documentType = null,
        /** @var Collection<int, CollectData> */
        public Collection $collects = new Collection,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            seriesName: Value::string($data, 'seriesName'),
            number: Value::string($data, 'number'),
            link: Value::nullableString($data, 'link'),
            documentType: Value::nullableString($data, 'documentType'),
            collects: CollectData::collect($data['collects'] ?? []),
            raw: $data,
        );
    }
}
