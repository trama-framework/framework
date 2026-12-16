<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\Meta;
use Trama\Data\Model;

/** A loom of a workshop of Acme. */
final readonly class Loom implements Model
{
    /**
     * @param  string  $foundWith  for a loom found alone: what the context of whoever asked said of the address
     */
    public function __construct(
        public string $id,
        public string $workshop,
        public string $name,
        public Meta $meta,
        public string $foundWith = '',
    ) {}
}
