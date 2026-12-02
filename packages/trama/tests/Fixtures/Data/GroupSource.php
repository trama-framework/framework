<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Criteria;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\Source;

/**
 * A list that is never cut in pages, so list() is written here.
 *
 * @extends Source<Group>
 */
final class GroupSource extends Source
{
    public function list(Criteria $criteria): ModelCollection
    {
        return $this->collectionFrom($this->api->getCollection('/groups'));
    }

    protected function toModel(Payload $payload): Group
    {
        return new Group($payload->string('id'), $payload->string('label'), $payload->meta());
    }
}
