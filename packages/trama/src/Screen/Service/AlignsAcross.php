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
     * breaks keeps it in each line, and an avatar moves with its text. It is
     * of this component alone: a container gives its items none. From that
     * screen up, or on every screen with no screen; written several times,
     * the widest screen that applies wins.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment, ?Screen $from = null): static
    {
        return clone ($this, ['horizontalAlignment' => $this->horizontalAlignment->at($alignment, $from)]);
    }
}
