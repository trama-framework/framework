<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A commit of a repository: its id is its sha.
 */
final readonly class Commit implements Model
{
    /**
     * @param  string  $message  the first line of the message
     * @param  string  $author  the login of the author on GitHub, or the name in the commit when GitHub knows no account for it
     * @param  string  $authorAvatarUrl  the picture of that account, or "" when there is none
     * @param  ?DateTimeImmutable  $committedAt  when its author wrote it, or null when the commit does not say
     * @param  string  $repository  the full name of its repository, "owner/name"
     */
    public function __construct(
        public string $id,
        public string $message,
        public string $author,
        public string $authorAvatarUrl,
        public ?DateTimeImmutable $committedAt,
        public string $repository,
        public Meta $meta,
    ) {}
}
