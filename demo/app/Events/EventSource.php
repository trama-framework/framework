<?php

declare(strict_types=1);

namespace App\Events;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;

/**
 * What happened to customers, newest first. The API does not count this
 * list: it answers where the next and the previous pages are.
 *
 * @extends ApiSource<Event>
 */
final class EventSource extends ApiSource
{
    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/events';
    }

    protected function toModel(Payload $payload): Event
    {
        return new Event(
            id: $payload->string('id'),
            description: $payload->string('description'),
            customer: $payload->ref('customer'),
            happenedAt: $payload->dateTime('happenedAt')->format('Y-m-d H:i'),
            meta: $payload->meta(),
        );
    }
}
