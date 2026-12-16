<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use Trama\Data\Meta;
use Trama\Data\Model;

/** A group of customers. It has a computed property, so its properties are readonly and its class is not. */
final class Group implements Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly Meta $meta,
    ) {}

    /** Its id and its label, the label of an option that shows both. */
    public string $idAndLabel {
        get => "{$this->id} · {$this->label}";
    }
}
