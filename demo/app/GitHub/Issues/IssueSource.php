<?php

declare(strict_types=1);

namespace App\GitHub\Issues;

use App\GitHub\GitHubApiContract;
use DateTimeZone;
use Trama\Data\Api\ApiConfig;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The issues of whoever is signed in, across every repository they see.
 *
 * GitHub answers pull requests in this list too, because for it a pull
 * request is an issue. They are shown, each said to be what it is: leaving
 * them out here would make pages of uneven sizes, since GitHub counts them
 * in each page it cuts.
 *
 * @extends ApiSource<Issue>
 */
final class IssueSource extends ApiSource
{
    /** The repository the list being read is of, when one was chosen: its issues do not repeat it. */
    private ?string $repository = null;

    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /** The repository is not a filter of GitHub: it is in the address. GitHub sorts by "updated", which is not "updated_at". */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->url->filtersInPath('repository');
        $config->model->sortableAs(['updatedAt' => 'updated']);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        $repository = $criteria?->filter('repository');

        return $repository === null ? '/issues' : '/repos/'.implode('/', array_map(rawurlencode(...), explode('/', (string) $repository, 2))).'/issues';
    }

    /**
     * For GitHub, saying nothing is not asking for everything: with no
     * "state" it answers the open ones, and with no "filter" the ones
     * assigned to the person. So a filter the person left blank is sent as
     * "all".
     *
     * GET /issues cannot be narrowed to one repository. With a repository
     * chosen, the list is GET /repos/{owner}/{repo}/issues, which has the
     * same "state", "sort" and "direction", and no "filter": whose issues
     * they are is said there by the login of a person, in "assignee",
     * "creator" or "mentioned". GitHub is then asked who the person is.
     */
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $filters = ['filter' => 'all', 'state' => 'all', ...$criteria->filters];
        $repository = $criteria->filter('repository');
        unset($filters['repository']);

        if (is_string($repository) && str_contains($repository, '/')) {
            // In the address, not in the query: path() reads it from here.
            $filters['repository'] = $repository;
            $whose = $filters['filter'];
            unset($filters['filter']);

            $by = ['assigned' => 'assignee', 'created' => 'creator', 'mentioned' => 'mentioned'][is_string($whose) ? $whose : ''] ?? null;

            if ($by !== null) {
                $filters[$by] = $this->api->getOne('/user')->attributes['login'] ?? '';
            }
        }

        $this->repository = isset($filters['repository']) && is_string($filters['repository']) ? $filters['repository'] : null;

        try {
            return parent::list($context, $criteria->withFilters($filters));
        } finally {
            $this->repository = null;
        }
    }

    protected function toModel(Payload $payload): Issue
    {
        return new Issue(
            id: $payload->string('id'),
            title: $payload->string('title'),
            // The list of one repository does not repeat it in each issue.
            repository: $payload->nullableNested('repository')?->string('fullName') ?? $this->repository ?? '',
            // Only a pull request has this key.
            kind: $payload->nullableNested('pullRequest') === null ? 'Issue' : 'Pull request',
            state: ucfirst($payload->string('state')),
            updatedAt: $payload->dateTime('updatedAt')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
            meta: $payload->meta(),
        );
    }
}
