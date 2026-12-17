<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\Ref;

final readonly class Customer implements Model
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $blocked,
        public ?Ref $group,
        public Meta $meta,
    ) {}
}
