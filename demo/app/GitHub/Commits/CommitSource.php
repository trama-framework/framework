<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use App\GitHub\GitHubApiContract;
use DateTimeZone;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The commits of one repository, the latest first: GET
 * /repos/{owner}/{repo}/commits, of its default branch. GitHub sorts this
 * list by nothing: it is in the order of the history. With no repository
 * chosen there is nothing to ask.
 *
 * @extends ApiSource<Commit>
 */
final class CommitSource extends ApiSource
{
    private ?string $repository = null;

    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    protected function path(DataContext $context): ?string
    {
        return $this->repository === null ? null : '/repos/'.implode('/', array_map(rawurlencode(...), explode('/', $this->repository, 2))).'/commits';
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
            return parent::list(new Criteria(pageSize: $criteria->pageSize, cursor: $criteria->cursor));
        } finally {
            $this->repository = null;
        }
    }

    protected function toModel(Payload $payload): Commit
    {
        $commit = $payload->nested('commit');
        $author = $payload->nullableNested('author');
        $written = $commit->nullableNested('author');

        return new Commit(
            id: $payload->string('sha'),
            message: strtok($commit->string('message'), "\n") ?: '',
            author: $author?->nullableString('login') ?? $written?->nullableString('name') ?? '',
            authorAvatarUrl: $author?->nullableString('avatarUrl') ?? '',
            committedAt: $written?->nullableDateTime('date')?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d') ?? '',
            meta: $payload->meta(),
        );
    }
}
