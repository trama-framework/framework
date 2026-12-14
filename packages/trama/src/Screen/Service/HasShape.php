<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\Shape;

/**
 * The shape a picture is cut to, by screen. The component keeps it in its
 * property $shape, a ByScreen of its shapes, null for the shape of the
 * component.
 */
trait HasShape
{
    /**
     * The shape it is cut to: with square corners, with rounded corners, or
     * a circle when it is as wide as it is tall. From that screen up, or on
     * every screen with no screen; written several times, the widest screen
     * that applies wins. By default the shape of the component: a circle
     * for an avatar, slightly rounded corners for an image.
     */
    public function shape(Shape $shape, ?Screen $from = null): static
    {
        return clone ($this, ['shape' => $this->shape->at($shape, $from)]);
    }
}
