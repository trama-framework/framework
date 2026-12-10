<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;

/**
 * A list its API paginates by cursor: it says where the next page is, and
 * never how many there are.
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
        return new Event($payload->string('id'), $payload->string('description'), $payload->ref('customer'), $payload->meta());
    }
}
