<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Meta;
use Trama\Data\Model;

final readonly class OrderItem implements Model
{
    public function __construct(
        public string $id,
        public string $product,
        public int $quantity,
        public string $unitPrice,
        public Meta $meta,
    ) {}
}
