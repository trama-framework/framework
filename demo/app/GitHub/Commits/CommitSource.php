<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use App\GitHub\GitHubApiContract;
use DateTimeZone;
use Trama\Data\Api\ApiConfig;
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
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /** The repository is not a filter of GitHub: it is in the address of the list. */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->url->filtersInPath('repository');

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        $repository = $criteria?->filter('repository');

        return $repository === null ? null : '/repos/'.implode('/', array_map(rawurlencode(...), explode('/', (string) $repository, 2))).'/commits';
    }

    /** With no repository chosen there is nothing to ask. Nothing but the repository is a filter of this list. */
    public function list(Criteria $criteria): ModelCollection
    {
        $repository = $criteria->filter('repository');

        if (! is_string($repository) || ! str_contains($repository, '/')) {
            return new ModelCollection([]);
        }

        return parent::list(new Criteria(filters: ['repository' => $repository], pageSize: $criteria->pageSize, cursor: $criteria->cursor));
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
