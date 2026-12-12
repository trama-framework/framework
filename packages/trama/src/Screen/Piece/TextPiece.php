<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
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
final readonly class TextPiece implements Labelled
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

    public function __construct(
        public ?string $text,
        ?Size $size = null,
        public ?Color $color = null,
        public ?Weight $weight = null,
        public ?int $lines = null,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->horizontalAlignment = $across;
        $this->size = new ByScreen($size);

        if ($lines !== null && $lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }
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
        return clone ($this, ['color' => null]);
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
        if ($this->lines !== null && ! $this->isMissing()) {
            $text = e((string) $this->text);

            return '<span class="'.trim('trama-line-clamp '.$classes).'" style="--trama-line-clamp: '.$this->lines.'" title="'.$text.'">'.$text.'</span>';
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

        return $this->lines === null ? $text : '<span class="trama-line-clamp" style="--trama-line-clamp: '.$this->lines.'" title="'.$text.'">'.$text.'</span>';
    }

    /** @internal */
    public function labelledClasses(): string
    {
        // A missing text is muted, whatever its colour: the dash says nothing.
        return $this->classes($this->isMissing() ? Color::Muted : $this->color);
    }

    private function classes(?Color $color): string
    {
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            StyleClasses::color($color),
            StyleClasses::weight($this->weight),
            Aligned::classes($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }
}
