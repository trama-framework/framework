<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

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
 * The pull requests of whoever is signed in, across every repository GitHub
 * sees, the ones updated last first: GET /search/issues with "type:pr". The
 * state and the role of the person narrow it, each a qualifier.
 *
 * @extends ApiSource<PullRequest>
 */
final class PullRequestSource extends ApiSource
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

    /** The qualifier of each state the table offers. */
    private const array STATES = ['open' => ['is' => 'open'], 'merged' => ['is' => 'merged'], 'closed' => ['is' => 'closed'], 'draft' => ['draft' => 'true']];

    /** The qualifier of each role of the person the table offers. */
    private const array ROLES = ['mine' => 'author', 'review' => 'review-requested', 'assigned' => 'assignee', 'involved' => 'involves'];

    protected function apiContract(): string
    {
        return GitHubSearchApiContract::class;
    }

    /** The ones updated last first: GitHub sorts by "updated". */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->sortBy('updatedAt', SortDirection::Descending);
        $config->model->sortableAs(['updatedAt' => 'updated']);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/search/issues';
    }

    /** The filters of the table, as qualifiers of the search, the role said by the login of whoever is signed in. */
    public function list(Criteria $criteria): ModelCollection
    {
        $state = $criteria->filter('state');
        $role = $criteria->filter('role');

        return parent::list(new Criteria(
            filters: [
                'type' => 'pr',
                // No state chosen: the pull requests in every state.
                ...(is_string($state) ? self::STATES[$state] ?? [] : []),
                // No role chosen: the ones the person opened.
                (is_string($role) ? self::ROLES[$role] ?? 'author' : 'author') => $this->login(),
            ],
            orderBy: $criteria->orderBy,
            orderDir: $criteria->orderDir,
            pageSize: $criteria->pageSize,
            cursor: $criteria->cursor,
        ));
    }

    /** A pull request found is an issue with "pull_request"; its repository is said by its address. */
    protected function toModel(Payload $payload): PullRequest
    {
        $user = $payload->nullableNested('user');
        $pull = $payload->nullableNested('pullRequest');

        return new PullRequest(
            id: $payload->string('id'),
            title: $payload->string('title'),
            state: match (true) {
                $pull?->nullableString('mergedAt') !== null => 'Merged',
                $payload->string('state') === 'closed' => 'Closed',
                $payload->nullableBool('draft') === true => 'Draft',
                default => 'Open',
            },
            author: $user?->nullableString('login') ?? '',
            authorAvatarUrl: $user?->nullableString('avatarUrl') ?? '',
            updatedAt: $payload->dateTime('updatedAt')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
            repository: (string) preg_replace('#^https://api\.github\.com/repos/#', '', $payload->string('repositoryUrl')),
            meta: $payload->meta(),
        );
    }
}
