<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use Trama\Data\Api\ApiConfig;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;
use Trama\Data\SortDirection;

/**
 * The repositories of whoever signed in that were pushed to last: GET
 * /user/repos sorted by "pushed", the latest first, unless a table says
 * another order.
 *
 * @extends ApiSource<Repository>
 */
final class RecentRepositorySource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /** The ones pushed to last first, as GitHub says it: "pushed", which is not "pushed_at". */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->sortBy('pushedAt', SortDirection::Descending);
        $config->model->sortableAs(['pushedAt' => 'pushed']);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/user/repos';
    }

    protected function toModel(Payload $payload): Repository
    {
        return new RepositoryRecords()->toModel($payload);
    }
}
