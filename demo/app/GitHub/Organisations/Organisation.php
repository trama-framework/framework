<?php

declare(strict_types=1);

namespace App\GitHub\Organisations;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * An organisation the person belongs to on GitHub.
 */
final readonly class Organisation implements Model
{
    /**
     * @param  string  $description  what the organisation says of itself, or "" when it says nothing
     */
    public function __construct(
        public string $id,
        public string $login,
        public string $avatarUrl,
        public string $description,
        public Meta $meta,
    ) {}
}
