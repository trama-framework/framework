<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use App\GitHub\GitHubLogin;
use App\GitHub\GitHubSearchApiContract;
use DateTimeZone;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\Apis;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\SortDirection;

/**
 * The commits of whoever is signed in, across every repository GitHub sees,
 * the latest first: GET /search/commits with "author:{login}". A repository
 * chosen narrows it with "repo:owner/name".
 *
 * @extends ApiSource<Commit>
 */
final class CommitSource extends ApiSource
{
    /**
     * The session of whoever is signed in, kept as the source is built: the filters of a list are written before the
     * call, and only path() is handed the context.
     */
    public function __construct(private readonly Apis $apisOfTheRequest)
    {
        parent::__construct($apisOfTheRequest);
    }

    /** The login of whoever is signed in, which the session keeps as the username. */
    private function login(): string
    {
        return GitHubLogin::of($this->apisOfTheRequest->session, self::class);
    }

    protected function apiContract(): string
    {
        return GitHubSearchApiContract::class;
    }

    /** The latest first: GitHub sorts the commits found by "author-date". */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->sortBy('committedAt', SortDirection::Descending);
        $config->model->sortableAs(['committedAt' => 'author-date']);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/search/commits';
    }

    /** The filters of the table, as qualifiers of the search: the author is whoever is signed in. */
    public function list(Criteria $criteria): ModelCollection
    {
        return parent::list(new Criteria(
            filters: [
                'author' => $this->login(),
                'repo' => $criteria->filter('repository'),
            ],
            orderBy: $criteria->orderBy,
            orderDir: $criteria->orderDir,
            pageSize: $criteria->pageSize,
            cursor: $criteria->cursor,
        ));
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
            repository: $payload->nested('repository')->string('fullName'),
            meta: $payload->meta(),
        );
    }
}
