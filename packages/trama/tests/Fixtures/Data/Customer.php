<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use DateTimeImmutable;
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
        public CustomerBillingAddress $billingAddress,
        public ?Ref $group,
        public DateTimeImmutable $createdAt,
        public Meta $meta,
    ) {}
}
