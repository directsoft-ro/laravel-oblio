<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Oblio\Oblio\Enums\ReferenceDocumentType;

final readonly class ReferenceDocument extends RequestData
{
    /**
     * @param  bool|null  $refund  true for a full credit note (storno)
     */
    public function __construct(
        public ReferenceDocumentType $type,
        public string $seriesName,
        public int|string $number,
        public ?bool $refund = null,
    ) {
        //
    }
}
