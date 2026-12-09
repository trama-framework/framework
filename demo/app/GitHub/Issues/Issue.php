<?php

declare(strict_types=1);

namespace App\GitHub\Issues;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * An issue of a repository of GitHub, or a pull request: for this list of
 * GitHub the two are the same kind of thing, told apart by one key.
 */
final readonly class Issue implements Model
{
    /**
     * @param  string  $repository  the owner and the name of its repository: "acme/loom"
     * @param  string  $kind  "Issue" or "Pull request"
     * @param  string  $state  "Open" or "Closed"
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $repository,
        public string $kind,
        public string $state,
        public string $updatedAt,
        public Meta $meta,
    ) {}
}
