<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;

/**
 * Where the text of a component stands across its room, by screen. The
 * component keeps it in its property $horizontalAlignment, a ByScreen of its
 * alignments, null where none is written.
 */
trait AlignsAcross
{
    /**
     * Where its text stands across its room, as CSS text-align: at the left,
     * in the center or at the right, each line of a text that breaks. With
     * none written, it has the one it inherits from what holds it; written,
     * it has its own. On a row or a stack it places the group too, and on a
     * grid each item in its cell. An item of a stack or of a grid is as wide
     * as what it holds at the center or at the right, in a grid never wider
     * than its cell, and fills its room at the left or with none written.
     * The text alignment of the three reaches the text of their items; on a
     * column, its cells, not its head; on a label, the label alone. From
     * that screen up, or on every screen with no screen; written several
     * times, the widest screen that applies wins.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment, ?Screen $from = null): static
    {
        return clone ($this, ['horizontalAlignment' => $this->horizontalAlignment->at($alignment, $from)]);
    }
}
