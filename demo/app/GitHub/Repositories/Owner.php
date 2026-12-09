<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * Who may own a repository the person sees: the person, or an organisation
 * they belong to. Known by the login, which is its id here.
 */
final readonly class Owner implements Model
{
    public function __construct(
        public string $id,
        public string $login,
        public Meta $meta,
    ) {}
}
