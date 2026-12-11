<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A pull request of a repository.
 */
final readonly class PullRequest implements Model
{
    /**
     * @param  string  $state  "Open", "Draft", "Merged" or "Closed"
     * @param  string  $repository  the full name of its repository, "owner/name"
     * @param  string  $author  the login of who opened it, or "" when GitHub no longer knows the account
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $state,
        public string $author,
        public string $authorAvatarUrl,
        public string $updatedAt,
        public string $repository,
        public Meta $meta,
    ) {}
}
