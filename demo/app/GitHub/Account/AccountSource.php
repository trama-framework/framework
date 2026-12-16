<?php

declare(strict_types=1);

namespace App\GitHub\Account;

use App\GitHub\GitHubApiContract;
use LogicException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The account of whoever signed in: GET /user, which has no id in its
 * address. Whatever id a display asks for, this is the one record there is.
 *
 * @extends ApiSource<Account>
 */
final class AccountSource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        return $this->modelFrom($this->api->getOne('/user'));
    }

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        throw new LogicException('There is one account: the one of whoever signed in. Ask for it with find().');
    }

    protected function toModel(Payload $payload): Account
    {
        $login = $payload->string('login');
        $name = $payload->nullableString('name');

        return new Account(
            id: $payload->string('id'),
            login: $login,
            name: $name === null || $name === '' ? $login : $name,
            avatarUrl: $payload->nullableString('avatarUrl') ?? '',
            publicRepositories: $payload->nullableInt('publicRepos') ?? 0,
            followers: $payload->nullableInt('followers') ?? 0,
            following: $payload->nullableInt('following') ?? 0,
            since: $payload->dateTime('createdAt')->format('M Y'),
            meta: $payload->meta(),
        );
    }
}
