<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
use Trama\Screen\Color;
use Trama\Screen\Size;
use Trama\Screen\Tint;
use Trama\Screen\Weight;

/** A text, escaped, with the size, the colour and the weight a value of a display offers. */
final readonly class TextPiece implements Piece
{
    public function __construct(
        public string $text,
        public ?Size $size = null,
        public ?Color $color = null,
        public ?Weight $weight = null,
        public ?int $lines = null,
    ) {
        if ($lines !== null && $lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }
    }

    /** The size of the text, on the scale of the panel. By default the size of the place. */
    public function size(Size $size): self
    {
        return new self($this->text, $size, $this->color, $this->weight, $this->lines);
    }

    /** What the colour of the text means; the theme gives the shade. By default the colour of the place. */
    public function color(Color $color): self
    {
        return new self($this->text, $this->size, $color, $this->weight, $this->lines);
    }

    /** How heavy the text is drawn. By default the weight of the place. */
    public function weight(Weight $weight): self
    {
        return new self($this->text, $this->size, $this->color, $weight, $this->lines);
    }

    /**
     * The text in so many lines at most: past the last one it is cut with an
     * ellipsis, and the whole text is in its title. The text reduced, never
     * a height fixed.
     */
    public function lineClamp(int $lines): self
    {
        return new self($this->text, $this->size, $this->color, $this->weight, $lines);
    }

    public function draw(): string
    {
        $classes = array_filter([
            $this->size === null ? null : 'trama-display-size-'.match ($this->size) {
                Size::Small => 'small',
                Size::Medium => 'medium',
                Size::Large => 'large',
                Size::ExtraLarge => 'extra-large',
            },
            $this->color === null ? null : Tint::classOf($this->color),
            $this->weight === null ? null : 'trama-display-weight-'.match ($this->weight) {
                Weight::Normal => 'normal',
                Weight::Medium => 'medium',
                Weight::Bold => 'bold',
            },
        ]);

        if ($this->lines !== null) {
            return '<span class="'.implode(' ', ['trama-line-clamp', ...$classes]).'" style="--trama-line-clamp: '.$this->lines.'" title="'.e($this->text).'">'.e($this->text).'</span>';
        }

        return $classes === [] ? e($this->text) : '<span class="'.implode(' ', $classes).'">'.e($this->text).'</span>';
    }
}
