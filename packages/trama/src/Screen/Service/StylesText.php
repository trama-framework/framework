<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

/**
 * The services of a text that is part of a component, a label or a title:
 * its size, colour, weight and alignment, each by screen. The component keeps
 * them in its properties $size, $color, $weight and $horizontalAlignment,
 * each a ByScreen, null where it is the one of its place.
 */
trait StylesText
{
    use AlignsAcross;
    use HasColor;
    use HasSize;
    use HasWeight;

    /**
     * The classes of its text: its size, colour, weight and alignment, on
     * every screen and from each screen written.
     *
     * @internal
     */
    public function textClasses(): string
    {
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            StyleClasses::color($this->color),
            StyleClasses::weight($this->weight),
            StyleClasses::horizontalAlignment($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }
}
