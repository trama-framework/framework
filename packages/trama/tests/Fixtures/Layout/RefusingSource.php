<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Source;
use Trama\Tests\Fixtures\Data\Customer;

/**
 * Customers written by hand, that an API behind them refuses to anybody: it
 * throws what an API that refuses the token throws.
 *
 * @extends Source<Customer>
 */
final class RefusingSource extends Source
{
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        throw ApiException::ofStatus(401, new ApiError('Who are you?'));
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        throw ApiException::ofStatus(401, new ApiError('Who are you?'));
    }
}
