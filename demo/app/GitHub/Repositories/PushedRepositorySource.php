<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use App\GitHub\GitHubLogin;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiList;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The repositories the person pushed to lately, the latest first, ten of
 * them: GET /users/{login}/events, the last 100 events, of which only the
 * pushes count, one repository each.
 *
 * @extends ApiSource<PushedRepository>
 */
final class PushedRepositorySource extends ApiSource
{
    /** How many repositories the list has, at most. */
    private const int SHOWN = 10;

    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /** The events are asked a hundred at a time: the most GitHub answers in a page. */
    protected function config(ApiConfig $config): ApiConfig
    {
        $config->request->pageSize(100);

        return $config;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/users/'.rawurlencode(GitHubLogin::of($context->session, self::class)).'/events';
    }

    /** Of the events, the pushes, one repository each in the order they came, the first ten. The list is not cut in pages. */
    protected function collectionFrom(ApiList $list): ModelCollection
    {
        $seen = [];
        $records = [];

        foreach ($list->items as $event) {
            $name = data_get($event->attributes, 'repo.name');

            if (($event->attributes['type'] ?? null) !== 'PushEvent' || ! is_string($name) || isset($seen[$name])) {
                continue;
            }

            $seen[$name] = true;
            $records[] = $event;

            if (count($records) === self::SHOWN) {
                break;
            }
        }

        return new ModelCollection(array_map($this->modelFrom(...), $records));
    }

    protected function toModel(Payload $payload): PushedRepository
    {
        $name = $payload->nested('repo')->string('name');

        return new PushedRepository(id: $name, fullName: $name, meta: $payload->meta());
    }
}
