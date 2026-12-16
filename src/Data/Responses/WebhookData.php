<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A registered webhook.
 */
final readonly class WebhookData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public int $id,
        public string $cif,
        public string $topic,
        public string $endpoint,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            id: Value::int($data, 'id'),
            cif: Value::string($data, 'cif'),
            topic: Value::string($data, 'topic'),
            endpoint: Value::string($data, 'endpoint'),
            raw: $data,
        );
    }
}
