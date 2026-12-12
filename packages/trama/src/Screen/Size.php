<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * How large something is drawn, on the scale of the panel. It is of Trama as
 * a whole: any component that has a size takes one of these, and never a
 * number of pixels.
 */
enum Size
{
    case Small;

    /** The size of the text of the panel. The default. */
    case Medium;

    case Large;

    case ExtraLarge;

    /**
     * The name the stylesheet of the panel gives the size, in its classes.
     *
     * @internal
     */
    public function key(): string
    {
        return match ($this) {
            self::Small => 'small',
            self::Medium => 'medium',
            self::Large => 'large',
            self::ExtraLarge => 'extra-large',
        };
    }
}
