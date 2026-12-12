<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * How the hint of a field is drawn in its tooltip: the size, colour, weight
 * and alignment of its text, each by screen.
 */
final readonly class HintStyle
{
    use StylesText;

    /** @var ByScreen<?Size> the size of its text; null is the one of a tooltip */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of its text; null is the one of a tooltip */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of its text; null is the one of a tooltip */
    public ByScreen $weight;

    /** @var ByScreen<?HorizontalAlignment> where its lines stand; null is the one of a tooltip */
    public ByScreen $horizontalAlignment;

    /** @internal A project receives a style in the function of hint(). */
    public function __construct()
    {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Weight> $weight */
        $weight = new ByScreen(null);
        /** @var ByScreen<?HorizontalAlignment> $alignment */
        $alignment = new ByScreen(null);
        $this->size = $size;
        $this->color = $color;
        $this->weight = $weight;
        $this->horizontalAlignment = $alignment;
    }
}
