<?php

declare(strict_types=1);

namespace Trama\Data;

/** The person who is signed in. */
final readonly class User
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
    ) {}
}
