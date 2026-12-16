<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use LogicException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The owners of repositories the person may choose: first the person, from
 * GET /user, then the organisations they belong to, from GET /user/orgs.
 * GitHub has no one list of both: this source joins them. GET /user/orgs
 * needs the scope "read:org", which the sign in asks for.
 *
 * @extends ApiSource<Owner>
 */
final class OwnerSource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $person = $this->modelFrom($this->api->getOne('/user'));
        $organisations = $this->collectionFrom($this->api->getPaginated('/user/orgs', new Criteria(pageSize: $criteria->pageSize)));

        return new ModelCollection([$person, ...$organisations->items]);
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        throw new LogicException('An owner is not found one at a time: GitHub has no address for it.');
    }

    protected function toModel(Payload $payload): Owner
    {
        return new Owner($payload->string('login'), $payload->string('login'), $payload->meta());
    }
}
