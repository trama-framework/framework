<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\Ref;

final readonly class Event implements Model
{
    public function __construct(
        public string $id,
        public string $description,
        public Ref $customer,
        public DateTimeImmutable $happenedAt,
        public Meta $meta,
    ) {}
}
