<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * A simple piece of a page: a text, an icon, an image or a list. It reads no
 * data and keeps no state: it is drawn with the page, where it is written,
 * and never loads apart.
 */
abstract readonly class PieceBlock extends Block
{
    /** A piece is always drawn with its page: there is nothing to load. */
    public function withPage(): static
    {
        return $this;
    }
}
