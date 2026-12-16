<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A pull request of a repository.
 */
final class PullRequest implements Model
{
    /**
     * @param  bool  $merged  whether it was merged
     * @param  bool  $closed  whether it is closed, merged or not
     * @param  bool  $draft  whether it is still a draft
     * @param  string  $repository  the full name of its repository, "owner/name"
     * @param  string  $author  the login of who opened it, or "" when GitHub no longer knows the account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly bool $merged,
        public readonly bool $closed,
        public readonly bool $draft,
        public readonly string $author,
        public readonly string $authorAvatarUrl,
        public readonly DateTimeImmutable $updatedAt,
        public readonly string $repository,
        public readonly Meta $meta,
    ) {}

    /** Where it stands, in one word: "Merged", "Closed", "Draft" or "Open". */
    public string $state {
        get => match (true) {
            $this->merged => 'Merged',
            $this->closed => 'Closed',
            $this->draft => 'Draft',
            default => 'Open',
        };
    }
}
