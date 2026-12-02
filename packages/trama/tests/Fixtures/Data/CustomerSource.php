<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\DataContext;
use Trama\Data\Payload;
use Trama\Data\Source;

/** @extends Source<Customer> */
final class CustomerSource extends Source
{
    protected function path(DataContext $context): ?string
    {
        return '/customers';
    }

    protected function toModel(Payload $payload): Customer
    {
        $address = $payload->nested('billingAddress');

        return new Customer(
            id: $payload->string('id'),
            name: $payload->string('name'),
            email: $payload->string('email'),
            blocked: $payload->bool('blocked'),
            billingAddress: new CustomerBillingAddress(
                zipCode: $address->string('zipCode'),
                street: $address->string('street'),
                city: $address->string('city'),
            ),
            group: $payload->nullableRef('group'),
            createdAt: $payload->dateTime('createdAt'),
            meta: $payload->meta(),
        );
    }
}
