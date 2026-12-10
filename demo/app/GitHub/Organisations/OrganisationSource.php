<?php

declare(strict_types=1);

namespace App\GitHub\Organisations;

use App\GitHub\GitHubApiContract;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;

/**
 * The organisations of whoever signed in: GET /user/orgs. It needs the scope
 * "read:org", which the sign in asks for; a token with no such scope is
 * answered 403.
 *
 * @extends ApiSource<Organisation>
 */
final class OrganisationSource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return '/user/orgs';
    }

    protected function toModel(Payload $payload): Organisation
    {
        return new Organisation(
            id: $payload->string('id'),
            login: $payload->string('login'),
            avatarUrl: $payload->nullableString('avatarUrl') ?? '',
            description: $payload->nullableString('description') ?? '',
            meta: $payload->meta(),
        );
    }
}
