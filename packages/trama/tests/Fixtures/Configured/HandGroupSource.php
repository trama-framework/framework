<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use LogicException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Source;
use Trama\Tests\Fixtures\Data\Group;

/**
 * Groups written by hand, with no API: it notes how many records it was asked for.
 *
 * @extends Source<Group>
 */
final class HandGroupSource extends Source
{
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        config()->set('hand-source-sizes', [...config('hand-source-sizes', []), $criteria->pageSize]);

        return new ModelCollection([new Group('north', 'North', new Meta), new Group('south', 'South', new Meta)]);
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        throw new LogicException('Nothing is found one at a time here.');
    }
}
