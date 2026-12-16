<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Override;

/**
 * Shared serialization for invoices, proformas and notices.
 */
abstract readonly class DocumentRequest extends RequestData
{
    /** Oblio spells this field "selesAgent". */
    protected const array RENAME = ['salesAgent' => 'selesAgent'];

    /**
     * A manual number implies disableAutoSeries=1.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $payload = parent::toArray();

        if (isset($payload['number'])) {
            $payload['disableAutoSeries'] = 1;
        }

        return $payload;
    }
}
