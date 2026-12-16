<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use Trama\Data\Api\ApiConfig;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The repositories of whoever is signed in: their own, the ones they
 * collaborate on, and the ones of their organisations. With an owner chosen,
 * the repositories of that owner only. And one repository, by its owner and
 * its name.
 *
 * GitHub has no list of the repositories of any owner: the person's own are
 * GET /user/repos with "affiliation=owner", and an organisation's are
 * GET /orgs/{org}/repos. The second has no "visibility": it has "type",
 * which takes "public" and "private" among other words.
 *
 * @extends ApiSource<Repository>
 */
final class RepositorySource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /**
     * GitHub sorts this list by words of its own: "full_name", which the
     * name of the column already is, and "pushed", which is not "pushed_at".
     * The owner of an organisation is in the address of the list, not in its
     * query.
     */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->model->sortableAs(['pushedAt' => 'pushed']);
        $config->request->url->filtersInPath('owner');

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        $owner = $criteria?->filter('owner');

        return $owner === null ? '/user/repos' : '/orgs/'.rawurlencode((string) $owner).'/repos';
    }

    /**
     * The owner is not a filter of GitHub: it says which list is asked. To
     * tell the person from an organisation, GitHub is asked who the person
     * is, once, only when an owner is chosen. The person's own are their
     * list with "affiliation=owner"; an organisation's are its list, whose
     * "visibility" is called "type" and is "all" when none is chosen.
     */
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $filters = $criteria->filters;
        $owner = $criteria->filter('owner');
        unset($filters['owner']);

        if (is_string($owner)) {
            if ($owner === ($this->api->getOne('/user')->attributes['login'] ?? null)) {
                $filters['affiliation'] = 'owner';
            } else {
                // In the address, not in the query: path() reads it from here.
                $filters['owner'] = $owner;
                $visibility = $filters['visibility'] ?? null;
                unset($filters['visibility']);
                $filters['type'] = is_string($visibility) ? $visibility : 'all';
            }
        }

        return parent::list($context, $criteria->withFilters($filters));
    }

    /**
     * One repository: GET /repos/{owner}/{name}. Its id here is the two as
     * its page reads them from its address, "acme/loom", and not the number
     * GitHub gives it, which no address of GitHub takes.
     */
    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        [$owner, $name] = [...explode('/', $id, 2), ''];

        return $this->modelFrom($this->api->getOne('/repos/'.rawurlencode($owner).'/'.rawurlencode($name)));
    }

    protected function toModel(Payload $payload): Repository
    {
        return new RepositoryRecords()->toModel($payload);
    }
}
