<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\Source;

/**
 * Records nested in another one: the path is written with the parent.
 *
 * @extends Source<OrderItem>
 */
final class OrderItemSource extends Source
{
    protected function path(DataContext $context): ?string
    {
        return "/orders/{$context->parentModel?->id}/items";
    }

    public function list(Criteria $criteria): ModelCollection
    {
        return $this->collectionFrom($this->api->getCollection("/orders/{$criteria->parentModel?->id}/items"));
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
