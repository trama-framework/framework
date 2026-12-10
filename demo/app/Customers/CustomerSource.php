<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;

/** @extends ApiSource<Customer> */
final class CustomerSource extends ApiSource
{
    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/customers';
    }

    protected function toModel(Payload $payload): Customer
    {
        return new Customer(
            id: $payload->string('id'),
            name: $payload->string('name'),
            email: $payload->string('email'),
            group: $payload->nullableRef('group'),
            meta: $payload->meta(),
        );
    }
}
