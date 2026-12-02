<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * A reference to another record: enough to show it and to find it.
 */
final readonly class Ref
{
    public function __construct(
        public string $id,
        public string $label,
    ) {}
}
