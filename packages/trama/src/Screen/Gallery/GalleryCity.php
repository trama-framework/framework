<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * A city the gallery shows in a select whose options come from a source.
 *
 * @internal
 */
final class GalleryCity implements Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly Meta $meta,
    ) {}

    /** Its name with its id, the label of an option that shows both. */
    public string $nameAndId {
        get => "{$this->name} ({$this->id})";
    }
}
