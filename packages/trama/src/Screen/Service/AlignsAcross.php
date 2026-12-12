<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;

/**
 * Where a component stands across its room, by screen. The component keeps
 * it in its property $horizontalAlignment, a ByScreen of its alignments.
 */
trait AlignsAcross
{
    /**
     * Where it stands across its room, its label and its text together: at
     * the left, the default, in the center or at the right. A text that
     * breaks keeps it in each line, and an avatar moves with its text. On a
     * row or a stack it places the group, and its text alignment reaches the
     * text of its items, as CSS text-align does; an item that says its own
     * keeps it. From that
     * screen up, or on every screen with no screen; written several times,
     * the widest screen that applies wins.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment, ?Screen $from = null): static
    {
        return clone ($this, ['horizontalAlignment' => $this->horizontalAlignment->at($alignment, $from)]);
    }
}
