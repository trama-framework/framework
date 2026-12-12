<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Size;

/**
 * What an affix of a field shows and how: a short text, an icon, or both, the
 * icon first, and their colour and size, by screen. It is only seen: nothing
 * happens on a click.
 */
final readonly class AffixStyle
{
    use HasColor;
    use HasIcon;
    use HasSize;

    /** @var ByScreen<?Color> the colour of what it shows, on every screen and from each screen written; null is the one of the field */
    public ByScreen $color;

    /** @var ByScreen<?Size> the size of what it shows, on every screen and from each screen written; null is the one of the field */
    public ByScreen $size;

    /** @internal A project receives a style in the function of affix(). */
    public function __construct(
        public ?string $text = null,
        public ?IconPart $icon = null,
    ) {
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        $this->color = $color;
        $this->size = $size;
    }

    /** A short text it shows, after its icon when it has one. */
    public function text(string $text): self
    {
        return clone ($this, ['text' => $text]);
    }
}
