<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use App\GitHub\GitHubApiContract;
use DateTimeZone;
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
    private ?string $repository = null;

    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    protected function path(DataContext $context): ?string
    {
        return $this->repository === null ? null : '/repos/'.implode('/', array_map(rawurlencode(...), explode('/', $this->repository, 2))).'/pulls';
    }

    /** The repository is not a filter of GitHub: it is in the address of the list. */
    public function list(Criteria $criteria): ModelCollection
    {
        $repository = $criteria->filters['repository'] ?? null;

        if (! is_string($repository) || ! str_contains($repository, '/')) {
            return new ModelCollection([]);
        }

        $this->repository = $repository;

        try {
            return parent::list(new Criteria(
                filters: ['state' => 'all'],
                orderBy: 'updated',
                orderDir: SortDirection::Descending,
                pageSize: $criteria->pageSize,
                cursor: $criteria->cursor,
            ));
        } finally {
            $this->repository = null;
        }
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
