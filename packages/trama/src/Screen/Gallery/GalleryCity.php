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
final readonly class GalleryCity implements Model
{
    public function __construct(
        public string $id,
        public string $name,
        public Meta $meta,
    ) {}
}
