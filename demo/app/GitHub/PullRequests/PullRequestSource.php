<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use App\GitHub\GitHubApiContract;
use DateTimeZone;
use Trama\Data\Api\ApiConfig;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\SortDirection;

/**
 * The pull requests of one repository, open or not, the ones updated last
 * first: GET /repos/{owner}/{repo}/pulls with "state=all" and "sort=updated".
 * With no repository chosen there is nothing to ask.
 *
 * @extends ApiSource<PullRequest>
 */
final class PullRequestSource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /**
     * The repository is not a filter of GitHub: it is in the address of the
     * list. The ones updated last come first, and GitHub sorts by "updated",
     * which is not "updated_at".
     */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->url->filtersInPath('repository');
        $config->request->sortBy('updatedAt', SortDirection::Descending);
        $config->model->sortableAs(['updatedAt' => 'updated']);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        $repository = $criteria?->filter('repository');

        return $repository === null ? null : '/repos/'.implode('/', array_map(rawurlencode(...), explode('/', (string) $repository, 2))).'/pulls';
    }

    /** With no repository chosen there is nothing to ask. Open or not, every pull request is asked. */
    public function list(Criteria $criteria): ModelCollection
    {
        $repository = $criteria->filter('repository');

        if (! is_string($repository) || ! str_contains($repository, '/')) {
            return new ModelCollection([]);
        }

        return parent::list(new Criteria(
            filters: ['repository' => $repository, 'state' => 'all'],
            pageSize: $criteria->pageSize,
            cursor: $criteria->cursor,
        ));
    }

    protected function toModel(Payload $payload): PullRequest
    {
        $user = $payload->nullableNested('user');

        return new PullRequest(
            id: $payload->string('id'),
            title: $payload->string('title'),
            state: match (true) {
                $payload->string('state') === 'closed' => 'Closed',
                $payload->nullableBool('draft') === true => 'Draft',
                default => 'Open',
            },
            author: $user?->nullableString('login') ?? '',
            authorAvatarUrl: $user?->nullableString('avatarUrl') ?? '',
            updatedAt: $payload->dateTime('updatedAt')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
            meta: $payload->meta(),
        );
    }
}
