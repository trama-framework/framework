<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;
use Trama\Screen\Block\Block;
use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Screen;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;

/**
 * Items side by side, a row, or one under the other, a stack, with no box
 * around them: pieces, grids and other containers, and on a page its
 * blocks. A row written from a screen is a row from that screen up and a
 * stack under it.
 *
 * horizontalAlignment() places the group in the room it has and sets the
 * alignment of its text, which the text of its items inherits, as CSS
 * text-align is inherited; an item that says its own keeps it.
 * verticalAlignment() is of the container alone: in a row it aligns the
 * items with one another, in a stack it places them in the height left.
 * gap() is the space between the items.
 *
 * In a grid that stretch()es, a stack is as tall as the tallest of its row,
 * and each block in it shares that height.
 */
final readonly class ContainerPiece extends Block implements Labelled
{
    use AlignsAcross;
    use AlignsInHeight;
    use DrawsItsLabel;
    use HasGap;

    /** @var ByScreen<HorizontalAlignment> where the group stands across its room, and the alignment of its text */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<VerticalAlignment> where the items stand in the height */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?Size> the space between the items; null is the one of its place */
    public ByScreen $gap;

    /**
     * @internal A project builds a container with the factory of its place: row() or stack().
     *
     * @param  list<mixed>  $items  pieces, grids and containers; on a page blocks too, inside a display values too
     * @param  bool  $isRow  whether its items stand side by side
     * @param  ?Screen  $from  for a row, the screen it is a row from; a stack under it
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $items,
        public bool $isRow = false,
        public ?Screen $from = null,
        public bool $comesWithPage = false,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<HorizontalAlignment> $across */
        $across = new ByScreen(HorizontalAlignment::Left);
        /** @var ByScreen<VerticalAlignment> $inHeight */
        $inHeight = new ByScreen(VerticalAlignment::Top);
        /** @var ByScreen<?Size> $gap */
        $gap = new ByScreen(null);
        $this->horizontalAlignment = $across;
        $this->verticalAlignment = $inHeight;
        $this->gap = $gap;
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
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
            StyleClasses::horizontalAlignment($this->horizontalAlignment),
            StyleClasses::verticalAlignment($this->verticalAlignment),
            StyleClasses::gap($this->gap),
        ], static fn (string $class): bool => $class !== ''));
    }

    /**
     * The container where it holds pieces only: in a cell, or under its
     * label.
     *
     * @internal
     */
    public function drawn(): string
    {
        if ($this->items === []) {
            throw new LogicException("A {$this->name()} of a cell holds nothing. A {$this->name()} holds at least one piece: \$cell->{$this->name()}([\$cell->text(...)]).");
        }

        $html = '';

        foreach ($this->items as $position => $item) {
            if ($item instanceof NewLinePiece) {
                throw self::holdsANewLine();
            }

            if (! $item instanceof Piece) {
                $kind = match (true) {
                    is_string($item) => 'a string',
                    $item instanceof Htmlable => 'HTML (an Htmlable)',
                    default => 'a '.get_debug_type($item),
                };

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
