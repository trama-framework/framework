<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * The size of a component, on the scale of the panel, by screen. The
 * component keeps it in its property $size, a ByScreen of its sizes.
 */
trait HasSize
{
    /**
     * How large it is drawn, from that screen up, or on every screen with no
     * screen; written several times, the widest screen that applies wins. By
     * default the size of the component, or of its place.
     */
    public function size(Size $size, ?Screen $from = null): static
    {
        return clone ($this, ['size' => $this->size->at($size, $from)]);
    }
}
