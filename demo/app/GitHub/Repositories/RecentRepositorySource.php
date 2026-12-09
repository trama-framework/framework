<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\SortDirection;

/**
 * The repositories of whoever signed in that were pushed to last: GET
 * /user/repos sorted by "pushed", the latest first, whatever the table says.
 *
 * @extends ApiSource<Repository>
 */
final class RecentRepositorySource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    protected function path(DataContext $context): ?string
    {
        return '/user/repos';
    }

    public function list(Criteria $criteria): ModelCollection
    {
        return parent::list(new Criteria(orderBy: 'pushed', orderDir: SortDirection::Descending, pageSize: $criteria->pageSize));
    }

    protected function toModel(Payload $payload): Repository
    {
        return new RepositoryRecords()->toModel($payload);
    }
}
