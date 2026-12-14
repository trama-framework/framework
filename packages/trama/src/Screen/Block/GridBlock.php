<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use LogicException;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasColumns;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Items laid out in a grid, with no box around them: blocks and pieces of a
 * page. It is of a page only. A display has none: there, a section gives
 * the columns. A cell of a table has none: there, a row and a stack
 * arrange. It behaves as a grid of CSS does: columns(n) on
 * every screen, as grid-cols-n, and columns(n, from: Screen::Medium) from
 * that screen up, as md:grid-cols-n; each item says how many columns it
 * takes and where it begins the same way. Under the smallest screen written,
 * a grid with no columns on every screen is one column, its items in the
 * written order.
 */
final readonly class GridBlock extends Block
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasColumns;
    use HasGap;
    use StylesText;

    /** @var ByScreen<VerticalAlignment> where each item stands in the height of its row, when it does not stretch */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?int> the columns on every screen and from each screen written; null on every screen is one */
    public ByScreen $columns;

    /** @var ByScreen<?HorizontalAlignment> where each item stands across its cell, and the alignment of its text, which the text of its items inherits; null fills the cell, with the alignment of its place */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<?Size> the space between what it holds; null is its own */
    public ByScreen $gap;

    /** @var ByScreen<?Size> the size of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $weight;

    /**
     * @internal A project builds a grid with the block factory: $block->grid().
     *
     * @param  list<mixed>  $items  blocks and pieces of a page
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $items,
        public bool $comesWithPage = false,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        /** @var ByScreen<?int> $columns */
        $columns = new ByScreen(null);
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->verticalAlignment = $alignment;
        $this->columns = $columns;
        $this->horizontalAlignment = $across;
        /** @var ByScreen<?Size> $gap */
        $gap = new ByScreen(null);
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
    }

    /**
     * A grid was written in a cell of a table, which has none.
     *
     * @internal
     */
    public static function notOfACell(): LogicException
    {
        return new LogicException('A cell of a table has a grid. A cell has no grid: a grid is of a page only. For items side by side, write $cell->row([...]); one under the other, $cell->stack([...]).');
    }
}
