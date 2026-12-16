<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * A list that is never cut in pages, so list() is written here.
 *
 * @extends ApiSource<Group>
 */
final class GroupSource extends ApiSource
{
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        return $this->collectionFrom($this->api->getCollection('/groups'));
    }

    protected function toModel(Payload $payload): Group
    {
        return new Group($payload->string('id'), $payload->string('label'), $payload->meta());
    }
}
