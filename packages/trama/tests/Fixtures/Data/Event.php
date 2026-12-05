<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\Ref;

final readonly class Event implements Model
{
    public function __construct(
        public string $id,
        public string $description,
        public Ref $customer,
        public Meta $meta,
    ) {}
}
