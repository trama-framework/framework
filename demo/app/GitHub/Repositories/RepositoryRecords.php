<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\Payload;

/**
 * Reads a repository as GitHub writes it, the same in every list of them.
 */
final readonly class RepositoryRecords
{
    public function toModel(Payload $payload): Repository
    {
        $owner = $payload->nested('owner');

        return new Repository(
            id: $payload->string('id'),
            fullName: $payload->string('fullName'),
            owner: $owner->string('login'),
            ownerAvatarUrl: $owner->nullableString('avatarUrl') ?? '',
            ownerIsOrganization: $owner->nullableString('type') === 'Organization',
            // An older answer has no "visibility": then "private" says it.
            visibility: $payload->nullableString('visibility') ?? ($payload->bool('private') ? 'private' : 'public'),
            language: $payload->nullableString('language') ?? '',
            pushedAt: $payload->nullableDateTime('pushedAt'),
            meta: $payload->meta(),
        );
    }
}
