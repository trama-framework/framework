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
     * grid or a section each item in its cell, the body of a section being
     * a grid of one column. At the center or at the right, an item of a
     * stack, of a grid or of a section is as wide as what it holds, and
     * never wider than the stack or than its cell: what does not fit stays
     * as with none written, a table scrolling inside itself. At the left or
     * with none written, it fills the stack or its cell. An item with a
     * width of its own keeps it in a stack: an avatar and a picture are not
     * stretched, and a text or a list of a page keeps its measure of 70
     * characters, also where one word of it is longer than a stack narrower
     * than that. A row never stretches its items: each is as wide as what
     * it holds, and those that can shrink do, to share the row, when they
     * do not fit in it together.
     * A text, code or keys and values that say their own stand at that side
     * of their cell in a grid and in a section, and of the stack in a
     * stack, whatever the container says, and their lines too; one that
     * says none follows its container, as a picture and an icon always do.
     * Not in a row, where the alignment is of the group along the line.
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
