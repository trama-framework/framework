<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\VerticalAlignment;

/**
 * Where what a component holds stands in the height it has, by screen. The
 * component keeps it in its property $verticalAlignment, a ByScreen of its
 * alignments.
 */
trait AlignsInHeight
{
    /**
     * Where what it holds stands in the height it has left, when it is
     * taller than what it holds: at the top, the default, in the middle, at
     * the bottom, or stretched, as tall as that height. A grid stretched
     * gives each item the height of the tallest of its row. In a grid, in a
     * section and in a row, each item stands so in the height of its row. With no room left it
     * shows no difference, and it is not refused: the same container may
     * stretch on a wide screen and stack on a phone. It is of this component
     * alone: what it holds does not inherit it. From that screen up, or on
     * every screen with no screen; written several times, the widest screen
     * that applies wins.
     */
    public function verticalAlignment(VerticalAlignment $alignment, ?Screen $from = null): static
    {
        return clone ($this, ['verticalAlignment' => $this->verticalAlignment->at($alignment, $from)]);
    }
}
