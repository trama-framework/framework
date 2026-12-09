<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use DateTimeZone;
use Trama\Data\Payload;

/**
 * Reads a repository as GitHub writes it, the same in every list of them.
 */
final readonly class RepositoryRecords
{
    public function toModel(Payload $payload): Repository
    {
        $meta = $payload->meta();
        $owner = $payload->nested('owner');

        return new Repository(
            id: $payload->string('id'),
            fullName: $payload->string('fullName'),
            owner: $owner->string('login'),
            ownerAvatarUrl: $owner->nullableString('avatarUrl') ?? '',
            ownerIsOrganization: $owner->nullableString('type') === 'Organization',
            // An older answer has no "visibility": then "private" says it.
            visibility: ucfirst($payload->nullableString('visibility') ?? ($payload->bool('private') ? 'private' : 'public')),
            language: $payload->nullableString('language') ?? '',
            // What the person may do, as GitHub wrote it in "permissions", the most they may first.
            access: match (true) {
                $meta->can('admin') => 'Admin',
                $meta->can('push') => 'Write',
                default => 'Read',
            },
            pushedAt: $payload->nullableDateTime('pushedAt')?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i') ?? '',
            meta: $meta,
        );
    }
}
