<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Color;
use Trama\Screen\Screen;

/**
 * The colour of a component, by what it means: the theme gives the shade. The
 * component keeps it in its property $color, a ByScreen of its colours, null
 * for the colour of its place.
 */
trait HasColor
{
    /**
     * What the colour means; the theme gives the shade. From that screen up,
     * or on every screen with no screen; written several times, the widest
     * screen that applies wins. By default the colour of the component, or of
     * its place.
     */
    public function color(Color $color, ?Screen $from = null): static
    {
        return clone ($this, ['color' => $this->color->at($color, $from)]);
    }
}
