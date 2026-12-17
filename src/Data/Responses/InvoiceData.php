<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use Illuminate\Support\Collection;

/**
 * An invoice from GET /docs/invoice/list. products and collects are empty unless requested.
 */
final readonly class InvoiceData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public int $id,
        public string $seriesName,
        public string $number,
        public ?string $issueDate,
        public ?string $dueDate,
        public string $currency,
        public ?float $exchangeRate,
        public float $total,
        public ?int $precision,
        public bool $draft,
        public bool $canceled,
        public ?string $link,
        public ?string $einvoiceLink,
        public ?ClientData $client,
        public ?EinvoiceStatusData $einvoiceStatus,
        /** @var Collection<int, ProductData> */
        public Collection $products = new Collection,
        /** @var Collection<int, CollectData> */
        public Collection $collects = new Collection,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            id: Value::int($data, 'id'),
            seriesName: Value::string($data, 'seriesName'),
            number: Value::string($data, 'number'),
            issueDate: Value::nullableString($data, 'issueDate'),
            dueDate: Value::nullableString($data, 'dueDate'),
            currency: Value::string($data, 'currency'),
            exchangeRate: Value::nullableFloat($data, 'exchangeRate'),
            total: Value::float($data, 'total'),
            precision: Value::nullableInt($data, 'precision'),
            draft: Value::bool($data, 'draft'),
            canceled: Value::bool($data, 'canceled'),
            link: Value::nullableString($data, 'link'),
            einvoiceLink: Value::nullableString($data, 'einvoice'),
            client: Value::array($data, 'client') === [] ? null : ClientData::fromArray(Value::array($data, 'client')),
            einvoiceStatus: Value::array($data, 'einvoiceStatus') === []
                ? null
                : EinvoiceStatusData::fromArray(Value::array($data, 'einvoiceStatus')),
            products: ProductData::collect($data['products'] ?? []),
            collects: CollectData::collect($data['collects'] ?? []),
            raw: $data,
        );
    }
}
