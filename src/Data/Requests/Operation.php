<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Oblio\Oblio\Enums\OperationType;

/**
 * A payment on a tax receipt (bon fiscal).
 */
final readonly class Operation extends RequestData
{
    public function __construct(
        public OperationType $type,
        public float|int $value,
    ) {
        //
    }
}
