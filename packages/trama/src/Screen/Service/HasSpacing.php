<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * The space above and under a component, by screen. The component keeps it
 * in its property $spacing, a ByScreen of its spacings.
 */
trait HasSpacing
{
    /**
     * The space above it and under it, on the scale of the panel, from that
     * screen up, or on every screen with no screen; written several times,
     * the widest screen that applies wins. By default none.
     */
    public function spacing(Size $spacing, ?Screen $from = null): static
    {
        return clone ($this, ['spacing' => $this->spacing->at($spacing, $from)]);
    }
}
