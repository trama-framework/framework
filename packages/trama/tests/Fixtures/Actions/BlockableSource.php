<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerBillingAddress;

/**
 * The customers of the demo API, which this source also blocks and unblocks.
 *
 * @extends ApiSource<Customer>
 */
final class BlockableSource extends ApiSource
{
    /** @param  DataContext<Customer>  $context */
    public function block(DataContext $context): void
    {
        $this->api->post('/customers/'.($context->model->id ?? '').'/block', ['reason' => $context->formData?->string('reason') ?? '']);
    }

    /** @param  DataContext<Customer>  $context */
    public function unblock(DataContext $context): void
    {
        $this->api->post('/customers/'.($context->model->id ?? '').'/unblock');
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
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
            billingAddress: new CustomerBillingAddress($address->string('zipCode'), $address->string('street'), $address->string('city')),
            group: $payload->nullableRef('group'),
            createdAt: $payload->dateTime('createdAt'),
            meta: $payload->meta(),
        );
    }
}
