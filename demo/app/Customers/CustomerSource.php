<?php

declare(strict_types=1);

namespace App\Customers;

use LogicException;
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

    /**
     * Blocks the customer in focus: POST /customers/{id}/block, with the
     * reason the person wrote. The API answers the customer as it is now.
     *
     * @param  DataContext<Customer>  $context
     */
    public function block(DataContext $context): Customer
    {
        return $this->modelFrom($this->api->post($this->operationOf($context, 'block'), ['reason' => $context->formData?->string('reason') ?? '']));
    }

    /**
     * Unblocks the customer in focus: POST /customers/{id}/unblock.
     *
     * @param  DataContext<Customer>  $context
     */
    public function unblock(DataContext $context): Customer
    {
        return $this->modelFrom($this->api->post($this->operationOf($context, 'unblock')));
    }

    /** @param  DataContext<Customer>  $context */
    private function operationOf(DataContext $context, string $operation): string
    {
        $customer = $context->model ?? throw new LogicException("A customer is {$operation}ed from a context with the customer in it.");

        return '/customers/'.rawurlencode($customer->id).'/'.$operation;
    }

    protected function toModel(Payload $payload): Customer
    {
        return new Customer(
            id: $payload->string('id'),
            name: $payload->string('name'),
            email: $payload->string('email'),
            blocked: $payload->bool('blocked'),
            group: $payload->nullableRef('group'),
            meta: $payload->meta(),
        );
    }
}
