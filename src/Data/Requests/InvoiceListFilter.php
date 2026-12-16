<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use Override;

/**
 * Filters for GET /docs/invoice/list.
 */
final readonly class InvoiceListFilter extends RequestData
{
    /**
     * @param  array{cif?: string, email?: string, phone?: string, code?: string}|null  $client
     * @param  bool|null  $draft  null ignores the flag
     * @param  'id'|'issueDate'|'number'|null  $orderBy
     * @param  'ASC'|'DESC'|null  $orderDir
     * @param  int  $page  zero-based
     * @param  int  $perPage  1 to 100
     */
    public function __construct(
        public ?string $seriesName = null,
        public int|string|null $number = null,
        public int|string|null $id = null,
        public ?array $client = null,
        public ?bool $draft = null,
        public ?bool $canceled = null,
        public ?bool $collected = null,
        public ?string $issuedAfter = null,
        public ?string $issuedBefore = null,
        public ?bool $withProducts = null,
        public ?bool $withCollects = null,
        public ?bool $withEinvoiceStatus = null,
        public ?string $orderBy = null,
        public ?string $orderDir = null,
        public int $page = 0,
        public int $perPage = 100,
    ) {
        //
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $payload = parent::toArray();
        unset($payload['page'], $payload['perPage']);

        // Oblio uses -1 to ignore a flag, 0 for false and 1 for true.
        foreach (['draft', 'canceled', 'collected'] as $flag) {
            $payload[$flag] = $this->{$flag} === null ? -1 : (int) $this->{$flag};
        }

        $perPage = max(1, min(100, $this->perPage));

        return [...$payload, 'limitPerPage' => $perPage, 'offset' => max(0, $this->page) * $perPage];
    }
}
