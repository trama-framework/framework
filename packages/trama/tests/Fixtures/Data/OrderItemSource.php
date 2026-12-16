<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * Records nested in another one: the path is written with the parent.
 *
 * @extends ApiSource<OrderItem>
 */
final class OrderItemSource extends ApiSource
{
    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return "/orders/{$context->parentModel?->id}/items";
    }

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        return $this->collectionFrom($this->api->getCollection("/orders/{$context->parentModel?->id}/items"));
    }

    protected function toModel(Payload $payload): OrderItem
    {
        return new OrderItem(
            id: $payload->string('id'),
            product: $payload->string('product'),
            quantity: $payload->int('quantity'),
            unitPrice: $payload->string('unitPrice'),
            meta: $payload->meta(),
        );
    }
}
