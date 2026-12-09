<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A repository the person sees on GitHub.
 */
final readonly class Repository implements Model
{
    /**
     * @param  string  $fullName  the owner and the name: "acme/loom"
     * @param  string  $ownerAvatarUrl  the address of the picture of the owner, which GitHub keeps
     * @param  bool  $ownerIsOrganization  whether the owner is an organisation, and not a person
     * @param  string  $visibility  "Public", "Private" or "Internal"
     * @param  string  $access  what the person may do in it, in one word: "Admin", "Write" or "Read"
     * @param  string  $pushedAt  when it was last pushed to, or "" for a repository nobody pushed to
     */
    public function __construct(
        public string $id,
        public string $fullName,
        public string $owner,
        public string $ownerAvatarUrl,
        public bool $ownerIsOrganization,
        public string $visibility,
        public string $language,
        public string $access,
        public string $pushedAt,
        public Meta $meta,
    ) {}
}
