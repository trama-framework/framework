<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;
use Trama\Tests\Fixtures\Data\Group;

/**
 * The customers of the demo API by their name alone, read through a contract that hides "name" in a query.
 *
 * @extends ApiSource<Group>
 */
final class HiddenNameSource extends ApiSource
{
    protected function apiContract(): string
    {
        return HiddenNameContract::class;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/customers';
    }

    protected function toModel(Payload $payload): Group
    {
        return new Group($payload->string('id'), $payload->string('name'), $payload->meta());
    }
}
