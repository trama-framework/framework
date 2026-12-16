<?php

declare(strict_types=1);

namespace App\GitHub\Issues;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * An issue of a repository of GitHub, or a pull request: for this list of
 * GitHub the two are the same kind of thing, told apart by one key.
 */
final class Issue implements Model
{
    /**
     * @param  string  $repository  the owner and the name of its repository: "acme/loom"
     * @param  bool  $isPullRequest  whether it is a pull request, and not an issue
     * @param  string  $state  as GitHub writes it: "open" or "closed"
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $repository,
        public readonly bool $isPullRequest,
        public readonly string $state,
        public readonly DateTimeImmutable $updatedAt,
        public readonly Meta $meta,
    ) {}

    /** What it is, in words: "Issue" or "Pull request". */
    public string $kind {
        get => $this->isPullRequest ? 'Pull request' : 'Issue';
    }
}
