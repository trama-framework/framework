<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Tests\Fixtures\Data\Event;

/**
 * A source that reads the context it is handed: the value in the address of
 * its page and the record its rows are of in path(), and the same value and
 * who is signed in as filters in list().
 *
 * @extends ApiSource<Event>
 */
final class OwnedEventSource extends ApiSource
{
    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/owners/'.rawurlencode($context->route('id')).'/customers/'.rawurlencode((string) $context->parentModel?->id).'/events';
    }

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        return parent::list($context, $criteria->withFilters([
            'seenBy' => $context->session?->user->email,
            'ownedBy' => $context->route('id'),
        ]));
    }

    protected function toModel(Payload $payload): Event
    {
        return new Event($payload->string('id'), $payload->string('description'), $payload->ref('customer'), $payload->meta());
    }
}
