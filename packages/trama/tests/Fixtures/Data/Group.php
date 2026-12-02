<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Meta;
use Trama\Data\Model;

final readonly class Group implements Model
{
    public function __construct(
        public string $id,
        public string $label,
        public Meta $meta,
    ) {}
}
