<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Oblio\Oblio\Enums\CollectType;

final readonly class Collect extends RequestData
{
    /**
     * @param  string|null  $seriesName  required for CollectType::Receipt
     * @param  string|null  $documentNumber  required for every other type
     * @param  float|int|null  $value  defaults to the full invoice total
     */
    public function __construct(
        public CollectType $type,
        public ?string $seriesName = null,
        public ?string $documentNumber = null,
        public float|int|null $value = null,
        public ?string $issueDate = null,
        public ?string $mentions = null,
    ) {
        //
    }
}
