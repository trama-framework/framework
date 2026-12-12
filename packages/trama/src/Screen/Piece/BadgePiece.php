<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Badge;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\HasIcon;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\StyleClasses;

/**
 * A text in a small rounded label, on a background of its colour, cut with
 * an ellipsis where the place is narrower, with an icon before it when
 * written. A text that is null or empty draws no badge: a short dash takes
 * its place.
 */
final readonly class BadgePiece implements Labelled
{
    use DrawsItsLabel;
    use HasIcon;
    use PlacedInAGrid;

    public function __construct(
        public ?string $text,
        public Color $color = Color::Default,
        public ?IconPart $icon = null,
        public ?Label $label = null,
    ) {}

    public function drawn(): string
    {
        // A missing text draws no badge: its short dash says it is missing.
        if (Missing::is($this->text)) {
            return '<span class="'.StyleClasses::color(Color::Muted).'">'.Missing::html().'</span>';
        }

        $icon = $this->icon?->html(IconSize::Small, 'trama-badge-icon') ?? '';

        // A name longer than the place is cut with an ellipsis: the whole name is in its title.
        return '<span class="'.Badge::classOf($this->color).' trama-piece-badge" title="'.e((string) $this->text).'">'.$icon.e((string) $this->text).'</span>';
    }
}
