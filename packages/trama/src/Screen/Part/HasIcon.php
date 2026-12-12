<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;
use Trama\Screen\Icon\IconSet;

/**
 * An icon in the fixed place a component has for it: before the text of a
 * badge, a label or a title. The component keeps it in its property $icon,
 * null for none.
 * An option of the component in hand is chained on it; an option of a part
 * is reached through the function of that part.
 */
trait HasIcon
{
    /**
     * An icon in its place, and, when written, a function that receives its
     * style and answers it changed: fn (IconStyle $icon) => $icon->color(...).
     * By default there is none.
     *
     * @param  ?Closure(IconStyle): IconStyle  $style
     */
    public function icon(IconSet $icon, ?Closure $style = null): static
    {
        return clone ($this, ['icon' => IconPart::of($icon, $style)]);
    }
}
