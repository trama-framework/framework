<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;

/**
 * The title of a component, in its head. The component keeps it in its
 * property $title, null for none: a component with no title() has no head.
 */
trait HasTitle
{
    /**
     * Its title, and, when written, a function that receives its style and
     * answers it changed: fn (TitleStyle $title) => $title->icon(...)->description(...).
     *
     * @param  ?Closure(TitleStyle): TitleStyle  $style
     */
    public function title(string $title, ?Closure $style = null): static
    {
        return clone ($this, ['title' => Title::of($title, $style)]);
    }
}
