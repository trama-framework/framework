<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Closure;
use Trama\Data\Api\ApiConfig;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;

/**
 * The customers of the demo API, with the choices a test writes in the
 * configuration "source-config", as the config() of the source. What path()
 * receives is kept in "source-paths", for the test to read.
 *
 * @extends ApiSource<Customer>
 */
final class ConfiguredCustomerSource extends ApiSource
{
    protected function config(ApiConfig $config): ApiConfig
    {
        $configure = config('source-config');

        return $configure instanceof Closure ? $configure($config) : $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        config()->set('source-paths', [...config('source-paths', []), $criteria]);

        $path = config('source-path', '/customers');

        return is_string($path) ? $path : '/customers';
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
