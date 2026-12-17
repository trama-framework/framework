<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * The README of a repository: the text GitHub shows under its files, as
 * written, in Markdown.
 */
final class Readme implements Model
{
    /**
     * @param  string  $id  the owner and the name of its repository: "acme/loom"
     * @param  ?string  $text  the text, in Markdown, or null for a repository with no README
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $text,
        public readonly Meta $meta,
    ) {}
}
