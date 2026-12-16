<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * A client (GET /nomenclature/clients, and the client of a listed invoice).
 */
final readonly class ClientData extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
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
        public bool $vatPayer = false,
        public ?int $clientId = null,
        public array $raw = [],
    ) {
        //
    }

    public static function fromArray(array $data): static
    {
        return new self(
            name: Value::string($data, 'name'),
            cif: Value::nullableString($data, 'cif'),
            rc: Value::nullableString($data, 'rc'),
            code: Value::nullableString($data, 'code'),
            address: Value::nullableString($data, 'address'),
            state: Value::nullableString($data, 'state'),
            city: Value::nullableString($data, 'city'),
            country: Value::nullableString($data, 'country'),
            iban: Value::nullableString($data, 'iban'),
            bank: Value::nullableString($data, 'bank'),
            email: Value::nullableString($data, 'email'),
            phone: Value::nullableString($data, 'phone'),
            contact: Value::nullableString($data, 'contact'),
            vatPayer: Value::bool($data, 'vatPayer'),
            clientId: Value::nullableInt($data, 'clientId'),
            raw: $data,
        );
    }
}
