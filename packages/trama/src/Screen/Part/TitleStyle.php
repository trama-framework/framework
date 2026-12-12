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
 * How the title of a component is drawn: with an icon before it, a
 * description under it, and its size, colour, weight and alignment, each by
 * screen.
 */
final readonly class TitleStyle
{
    use HasIcon;
    use StylesText;

    /** @var ByScreen<?Size> the size of its text; null is the one of a title */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of its text; null is the one of a title */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of its text; null is the one of a title */
    public ByScreen $weight;

    /** @var ByScreen<?HorizontalAlignment> where it stands across its head; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    /** @internal A project receives a style in the function of title(). */
    public function __construct(
        public ?IconPart $icon = null,
        public ?string $description = null,
    ) {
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

    /** A short text under the title, that says what the component holds. */
    public function description(string $description): self
    {
        return clone ($this, ['description' => $description]);
    }
}
