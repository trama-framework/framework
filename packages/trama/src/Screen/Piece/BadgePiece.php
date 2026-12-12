<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\HasIcon;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * A text in a small rounded label, on a background of its colour, cut with
 * an ellipsis where the place is narrower, with an icon before it when
 * written. A text that is null or empty draws no badge: a short dash takes
 * its place.
 */
final readonly class BadgePiece implements Labelled
{
    use DrawsItsLabel;
    use HasColor;
    use HasIcon;
    use HasSize;
    use PlacedInAGrid;

    /** @var ByScreen<Color> the colour of the badge, on every screen and from each screen written */
    public ByScreen $color;

    /** @var ByScreen<?Size> its size, on every screen and from each screen written; null is the one of the text around it */
    public ByScreen $size;

    /**
     * @param  Color  $color  the colour on every screen, as the factory writes it; color() says it again, or from a screen
     */
    public function __construct(
        public ?string $text,
        Color $color = Color::Default,
        public ?IconPart $icon = null,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<Color> $colors */
        $colors = new ByScreen($color);
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        $this->color = $colors;
        $this->size = $size;
    }

    public function drawn(): string
    {
        // A missing text draws no badge: its short dash says it is missing.
        if (Missing::is($this->text)) {
            return Missing::muted();
        }

        $icon = $this->icon?->html(Size::Small, 'trama-badge-icon') ?? '';
        // A name longer than the place is cut with an ellipsis: the whole name is in its title.
        $badge = '<span class="'.StyleClasses::badge($this->color).' trama-piece-badge" title="'.e((string) $this->text).'">'.$icon.e((string) $this->text).'</span>';
        $size = StyleClasses::size($this->size);

        // Its letters are a part of the text around it: a size is the one of that text.
        return $size === '' ? $badge : '<span class="'.$size.'">'.$badge.'</span>';
    }
}
