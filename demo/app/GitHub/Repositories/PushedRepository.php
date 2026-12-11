<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A repository the person pushed to lately: its full name is its id.
 */
final readonly class PushedRepository implements Model
{
    /**
     * @param  string  $id  the full name, "owner/name"
     */
    public function __construct(
        public string $id,
        public string $fullName,
        public Meta $meta,
    ) {}
}
