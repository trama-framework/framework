<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Color;

/**
 * The colour of a component, by what it means: the theme gives the shade. The
 * component keeps it in its property $color.
 */
trait HasColor
{
    /** What the colour means; the theme gives the shade. By default the colour of the component, or of its place. */
    public function color(Color $color): static
    {
        return clone ($this, ['color' => $color]);
    }
}
