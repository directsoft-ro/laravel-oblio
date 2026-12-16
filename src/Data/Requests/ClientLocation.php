<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

/**
 * Client work point (BT-71 … BT-80).
 */
final readonly class ClientLocation extends RequestData
{
    public function __construct(
        public string $name,
        public string $identity,
        public string $country,
        public string $state,
        public string $city,
        public string $address,
        public ?string $postalCode = null,
    ) {
        //
    }
}
