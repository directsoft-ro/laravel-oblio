<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A company the account can access (GET /nomenclature/companies).
 */
final readonly class CompanyData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $cif,
        public string $company,
        public string $userTypeAccess,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            cif: Value::string($data, 'cif'),
            company: Value::string($data, 'company'),
            userTypeAccess: Value::string($data, 'userTypeAccess'),
            raw: $data,
        );
    }
}
