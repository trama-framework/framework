<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
use Trama\Answered;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\ComesWithPage;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Service\Wraps;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Items side by side, a row, or one under the other, a stack, with no box
 * around them: pieces, sections and other containers, and on a page its
 * blocks and its grids. A row written from a screen is a row from that screen up and a
 * stack under it.
 *
 * horizontalAlignment() places the group in the room it has and sets the
 * alignment of its text, which the text of its items inherits, as CSS
 * text-align is inherited. In a stack, a text, code or keys and values
 * that say their own stand at that side of the stack, and their lines too;
 * in a row an item stands where the row places it, its own alignment being
 * of its lines alone.
 * verticalAlignment() is of the container alone: in a row it aligns the
 * items with one another, in a stack it places them in the height left.
 * gap() is the space between the items.
 *
 * An item of a stack fills the stack, or is as wide as what it holds when
 * the stack is at the center or at the right, and is never wider than the
 * stack: what does not fit stays as with no alignment, a table scrolling
 * inside itself. An item with a width of its own keeps it: an avatar and a
 * picture are not stretched, and a text or a list of a page keeps its
 * measure of 70 characters, also where one word of it is longer than a
 * stack narrower than that. A row never stretches its items: each is as
 * wide as what it holds, and those that can shrink do, to share the row,
 * when they do not fit in it together.
 *
 * In a grid that stretches, a stack is as tall as the tallest of its row,
 * and each block in it shares that height.
 */
final readonly class ContainerPiece extends Block implements Piece
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasGap;
    use StylesText;
    use Wraps;

    /** @var ByScreen<?HorizontalAlignment> where the group stands across its room, and the alignment of its text */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<VerticalAlignment> where the items stand in the height */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?Size> the space between the items; null is the one of its place */
    public ByScreen $gap;

    /** @var ByScreen<?Size> the size of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $weight;

    /** @var ByScreen<bool> whether a row puts on a new line the items that do not fit, as flex-wrap; by default none */
    public ByScreen $wraps;

    /**
     * @internal A project builds a container with the factory of its place: row() or stack().
     *
     * @param  list<mixed>  $items  pieces, sections and containers; on a page blocks and grids too
     * @param  bool  $isRow  whether its items stand side by side
     * @param  ?Screen  $from  for a row, the screen it is a row from; a stack under it
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $items,
        public bool $isRow = false,
        public ?Screen $from = null,
        public bool $comesWithPage = false,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        /** @var ByScreen<VerticalAlignment> $inHeight */
        $inHeight = new ByScreen(VerticalAlignment::Top);
        /** @var ByScreen<?Size> $gap */
        $gap = new ByScreen(null);
        $this->horizontalAlignment = $across;
        $this->verticalAlignment = $inHeight;
        $this->gap = $gap;
        /** @var ByScreen<?Size> $textSize */
        $textSize = new ByScreen(null);
        /** @var ByScreen<?Color> $textColor */
        $textColor = new ByScreen(null);
        /** @var ByScreen<?Weight> $textWeight */
        $textWeight = new ByScreen(null);
        $this->size = $textSize;
        $this->color = $textColor;
        $this->weight = $textWeight;
        /** @var ByScreen<bool> $wraps */
        $wraps = new ByScreen(false);
        $this->wraps = $wraps;
    }

    /**
     * The classes of the box of the container: whether it is a row or a
     * stack on each screen, its alignments and its gap.
     *
     * @internal
     */
    public function classes(): string
    {
        $direction = match (true) {
            ! $this->isRow => 'trama-stack',
            $this->from === null => 'trama-row',
            default => 'trama-stack trama-'.$this->from->key().'-row',
        };

        return implode(' ', array_filter([
            'trama-container',
            $direction,
            $this->textClasses(),
            StyleClasses::verticalAlignment($this->verticalAlignment),
            StyleClasses::gap($this->gap),
            StyleClasses::wrap($this->wraps),
        ], static fn (string $class): bool => $class !== ''));
    }

    /**
     * The container where it holds pieces only: in a cell.
     */
    public function draw(): string
    {
        if ($this->items === []) {
            throw new LogicException("A {$this->name()} of a cell holds nothing. A {$this->name()} holds at least one piece: \$cell->{$this->name()}([\$cell->text(...)]).");
        }

        $html = '';

        foreach ($this->items as $position => $item) {
            if ($item instanceof NewLinePiece) {
                throw self::holdsANewLine();
            }

            if ($item instanceof GridBlock) {
                throw GridBlock::notOfACell();
            }

            if (! $item instanceof Piece) {
                $kind = Answered::describe($item);

                throw new LogicException("A {$this->name()} of a cell has, at position {$position}, {$kind}, which is not a piece. In a cell, a row and a stack hold pieces only: write \$cell->text(...) for a text.");
            }

            $html .= $item->draw();
        }

        return '<div class="'.$this->classes().'">'.$html.'</div>';
    }

    /** "row" or "stack", for a message. */
    public function name(): string
    {
        return $this->isRow ? 'row' : 'stack';
    }

    /** A container was given newLine(): it places its items, and has no line to break. */
    public static function holdsANewLine(): LogicException
    {
        return new LogicException('A row or a stack has newLine(), which breaks a line of pieces. A row places its items side by side and a stack one under the other: there is no line to break. For a stack under a row, write $place->stack([...]) beside it.');
    }
}
