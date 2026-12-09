<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The repositories of whoever is signed in: their own, the ones they
 * collaborate on, and the ones of their organisations. With an owner chosen,
 * the repositories of that owner only.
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
    /** The owner of this list, while it is asked: null for every repository, or an organisation. */
    private ?string $organisation = null;

    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    protected function path(DataContext $context): ?string
    {
        return $this->organisation === null ? '/user/repos' : '/orgs/'.rawurlencode($this->organisation).'/repos';
    }

    /**
     * GitHub sorts this list by words of its own: "full_name", which the
     * name of the column already is, and "pushed", which is not "pushed_at".
     * The owner is not a filter of GitHub: it says which list is asked. To
     * tell the person from an organisation, GitHub is asked who the person
     * is, once, only when an owner is chosen.
     */
    public function list(Criteria $criteria): ModelCollection
    {
        $filters = $criteria->filters;
        $owner = $filters['owner'] ?? null;
        unset($filters['owner']);

        if (is_string($owner) && $owner !== '') {
            if ($owner === ($this->api->getOne('/user')->attributes['login'] ?? null)) {
                $filters['affiliation'] = 'owner';
            } else {
                $this->organisation = $owner;
                $visibility = $filters['visibility'] ?? null;
                unset($filters['visibility']);
                $filters['type'] = is_string($visibility) ? $visibility : 'all';
            }
        }

        try {
            return parent::list(new Criteria(
                filters: $filters,
                orderBy: $criteria->orderBy === 'pushedAt' ? 'pushed' : $criteria->orderBy,
                orderDir: $criteria->orderDir,
                page: $criteria->page,
                pageSize: $criteria->pageSize,
                parentModel: $criteria->parentModel,
                cursor: $criteria->cursor,
            ));
        } finally {
            $this->organisation = null;
        }
    }

    protected function toModel(Payload $payload): Repository
    {
        return new RepositoryRecords()->toModel($payload);
    }
}
