<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\Aligned;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\ClampsLines;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * A text, escaped, with its size, colour and weight. A text that is null or
 * empty is missing: a short dash, muted, takes its place, and a screen
 * reader says there is none.
 */
final readonly class TextPiece implements DrawnInAPlace, Labelled
{
    use AlignsAcross;
    use ClampsLines;
    use DrawsItsLabel;
    use HasColor;
    use HasSize;
    use HasWeight;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the text, on every screen and from each screen written */
    public ByScreen $size;

    /** @var ByScreen<?HorizontalAlignment> where its lines stand across its room; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<?Color> its colour, on every screen and from each screen written; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> its weight, on every screen and from each screen written; null is the one of its place */
    public ByScreen $weight;

    /** @var ByScreen<?int> the lines it is shown in at most, on every screen and from each screen written; null for no limit */
    public ByScreen $lines;

    public function __construct(
        public ?string $text,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Weight> $weight */
        $weight = new ByScreen(null);
        /** @var ByScreen<?int> $lines */
        $lines = new ByScreen(null);
        $this->horizontalAlignment = $across;
        $this->size = $size;
        $this->color = $color;
        $this->weight = $weight;
        $this->lines = $lines;
    }

    /** Whether the text is missing: null or empty. */
    public function isMissing(): bool
    {
        return Missing::is($this->text);
    }

    /**
     * The same text with no colour of its own: on a page, its paragraph
     * says the colour.
     *
     * @internal
     */
    public function withoutColor(): self
    {
        /** @var ByScreen<?Color> $none */
        $none = new ByScreen(null);

        return clone ($this, ['color' => $none]);
    }

    /**
     * The grey bar of the text while its place loads, in its size, so the
     * skeleton has the height the text will have.
     *
     * @internal
     */
    public function drawWaiting(): string
    {
        // Its classes as they will be: what is missing is not known yet.
        return '<span class="'.$this->classes($this->color).'"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></span>';
    }

    public function drawn(): string
    {
        $classes = $this->labelledClasses();

        // In so many lines at most, the text is one box with its classes: a new line after it is not one more line.
        if ($this->lines->written() !== [] && ! $this->isMissing()) {
            [$clamp, $style] = StyleClasses::lineClamp($this->lines);
            $text = e((string) $this->text);

            return '<span class="'.trim($clamp.' '.$classes).'" style="'.$style.'" title="'.$text.'">'.$text.'</span>';
        }

        $content = $this->labelledContent();

        return $classes === '' ? $content : '<span class="'.$classes.'">'.$content.'</span>';
    }

    /** @internal */
    public function labelledContent(): string
    {
        if ($this->isMissing()) {
            return Missing::html();
        }

        $text = e((string) $this->text);

        if ($this->lines->written() === []) {
            return $text;
        }

        [$clamp, $style] = StyleClasses::lineClamp($this->lines);

        return '<span class="'.$clamp.'" style="'.$style.'" title="'.$text.'">'.$text.'</span>';
    }

    /** @internal */
    public function labelledClasses(): string
    {
        // A missing text is muted, whatever its colour: the dash says nothing.
        /** @var ByScreen<?Color> $muted */
        $muted = new ByScreen(Color::Muted);

        return $this->classes($this->isMissing() ? $muted : $this->color);
    }

    /** @param  ByScreen<?Color>  $color */
    private function classes(ByScreen $color): string
    {
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            StyleClasses::color($color),
            StyleClasses::weight($this->weight),
            Aligned::classes($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }

    /** On a page, a text is a paragraph, in the colour of the text unless a colour is said. */
    public function drawIn(Place $place): ?string
    {
        return $place === Place::Page ? '<p class="trama-piece-text '.StyleClasses::color($this->color->orElse(Color::Default)).'">'.$this->withoutColor()->drawn().'</p>' : null;
    }
}
