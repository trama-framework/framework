<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * The space between the items of a component, by screen. The component keeps
 * it in its property $gap, a ByScreen of its gaps.
 */
trait HasGap
{
    /**
     * The space between its items, on the scale of the panel, from that
     * screen up, or on every screen with no screen; written several times,
     * the widest screen that applies wins. By default, the space its place
     * keeps between what it holds: the blocks of a page, the values of a
     * display, the pieces of a cell.
     */
    public function gap(Size $gap, ?Screen $from = null): static
    {
        return clone ($this, ['gap' => $this->gap->at($gap, $from)]);
    }
}
