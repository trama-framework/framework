<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A repository the person sees on GitHub.
 */
final class Repository implements Model
{
    /**
     * @param  string  $fullName  the owner and the name: "acme/loom"
     * @param  string  $name  the name alone: "loom"
     * @param  ?string  $description  what it is, in a line, or null for a repository that says nothing
     * @param  int  $stars  how many people starred it
     * @param  string  $ownerAvatarUrl  the address of the picture of the owner, which GitHub keeps
     * @param  bool  $ownerIsOrganization  whether the owner is an organisation, and not a person
     * @param  string  $visibility  as GitHub writes it: "public", "private" or "internal"
     * @param  ?DateTimeImmutable  $pushedAt  when it was last pushed to, or null for a repository nobody pushed to
     * @param  Meta  $meta  what the person may do in it, as GitHub wrote it in "permissions"
     * @param  ?string  $htmlUrl  its page on GitHub, or null when GitHub sends none
     */
    public function __construct(
        public readonly string $id,
        public readonly string $fullName,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $owner,
        public readonly string $ownerAvatarUrl,
        public readonly bool $ownerIsOrganization,
        public readonly string $visibility,
        public readonly string $language,
        public readonly int $stars,
        public readonly ?DateTimeImmutable $pushedAt,
        public readonly Meta $meta,
        public readonly ?string $htmlUrl = null,
    ) {}

    /** What the person may do in it, in one word, the most they may first: "Admin", "Write" or "Read". */
    public string $access {
        get => match (true) {
            $this->meta->can('admin') => 'Admin',
            $this->meta->can('push') => 'Write',
            default => 'Read',
        };
    }
}
