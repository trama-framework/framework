<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Tint;
use Trama\Screen\Weight;

/** A text, escaped, with the size, the colour and the weight a value of a display offers. */
final readonly class TextPiece implements Piece
{
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the text, on every screen and from each screen written */
    public ByScreen $size;

    public function __construct(
        public string $text,
        ?Size $size = null,
        public ?Color $color = null,
        public ?Weight $weight = null,
        public ?int $lines = null,
    ) {
        $this->size = new ByScreen($size);

        if ($lines !== null && $lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }
    }

    /**
     * The size of the text, on the scale of the panel, from that screen up,
     * or on every screen with no screen; written several times, the widest
     * screen that applies wins. By default the size of the place.
     */
    public function size(Size $size, ?Screen $from = null): self
    {
        return clone ($this, ['size' => $this->size->at($size, $from)]);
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

    /** What the colour of the text means; the theme gives the shade. By default the colour of the place. */
    public function color(Color $color): self
    {
        return clone ($this, ['color' => $color]);
    }

    /** How heavy the text is drawn. By default the weight of the place. */
    public function weight(Weight $weight): self
    {
        return clone ($this, ['weight' => $weight]);
    }

    /**
     * The text in so many lines at most: past the last one it is cut with an
     * ellipsis, and the whole text is in its title. The text reduced, never
     * a height fixed.
     */
    public function lineClamp(int $lines): self
    {
        if ($lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }

        return clone ($this, ['lines' => $lines]);
    }

    /**
     * The grey bar of the text while its place loads, in its size, so the
     * skeleton has the height the text will have.
     *
     * @internal
     */
    public function drawWaiting(): string
    {
        return '<span class="'.implode(' ', $this->classes()).'"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></span>';
    }

    public function draw(): string
    {
        $classes = $this->classes();

        if ($this->lines !== null) {
            return '<span class="'.implode(' ', ['trama-line-clamp', ...$classes]).'" style="--trama-line-clamp: '.$this->lines.'" title="'.e($this->text).'">'.e($this->text).'</span>';
        }

        return $classes === [] ? e($this->text) : '<span class="'.implode(' ', $classes).'">'.e($this->text).'</span>';
    }

    /** @return list<string> */
    private function classes(): array
    {
        return array_values(array_filter([
            $this->size->classes(static fn (?Size $size): string => $size === null ? '' : 'trama-display-size-'.$size->key()),
            $this->color === null ? null : Tint::classOf($this->color),
            $this->weight === null ? null : 'trama-display-weight-'.match ($this->weight) {
                Weight::Normal => 'normal',
                Weight::Medium => 'medium',
                Weight::Bold => 'bold',
            },
        ]));
    }
}
