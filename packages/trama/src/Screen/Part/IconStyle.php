<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Size;

/**
 * How an icon is drawn: its colour and its size, by screen. By default it has
 * the colour of what holds it, and the size of its place.
 */
final readonly class IconStyle
{
    use HasColor;
    use HasSize;

    /** @var ByScreen<?Color> its colour, on every screen and from each screen written; null is the one of what holds it */
    public ByScreen $color;

    /** @var ByScreen<?Size> its size, on every screen and from each screen written; null is the one of its place */
    public ByScreen $size;

    /**
     * @internal A project receives a style in the function of icon().
     *
     * @param  ?ByScreen<?Color>  $color
     * @param  ?ByScreen<?Size>  $size
     */
    public function __construct(?ByScreen $color = null, ?ByScreen $size = null)
    {
        /** @var ByScreen<?Color> $none */
        $none = new ByScreen(null);
        /** @var ByScreen<?Size> $any */
        $any = new ByScreen(null);
        $this->color = $color ?? $none;
        $this->size = $size ?? $any;
    }
}
