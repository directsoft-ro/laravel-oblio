<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

final readonly class Client extends RequestData
{
    /**
     * @param  string  $name  person name, or company name for legal entities
     * @param  string|null  $cif  company CIF or the person's CNP
     * @param  bool|null  $save  update the client saved in Oblio
     * @param  bool|null  $autocomplete  fill the data from ANAF for Romanian companies
     */
    public function __construct(
        public string $name,
        public ?string $cif = null,
        public ?string $rc = null,
        public ?string $code = null,
        public ?string $address = null,
        public ?string $state = null,
        public ?string $city = null,
        public ?string $country = null,
        public ?string $iban = null,
        public ?string $bank = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $contact = null,
        public ?bool $vatPayer = null,
        public ?bool $save = null,
        public ?bool $autocomplete = null,
    ) {
        //
    }
}
