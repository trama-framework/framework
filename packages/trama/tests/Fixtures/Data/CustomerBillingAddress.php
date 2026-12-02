<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

final readonly class CustomerBillingAddress
{
    public function __construct(
        public string $zipCode,
        public string $street,
        public string $city,
    ) {}
}
