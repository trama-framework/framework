<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Screen;
use Trama\Screen\Service\ClampsLines;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/** A text, escaped, with the size, the colour and the weight a value of a display offers. */
final readonly class TextPiece implements Piece
{
    use ClampsLines;
    use HasColor;
    use HasSize;
    use HasWeight;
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
            StyleClasses::size($this->size),
            StyleClasses::color($this->color),
            StyleClasses::weight($this->weight),
        ], static fn (string $class): bool => $class !== ''));
    }
}
