<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Answered;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Part\HasTitle;
use Trama\Screen\Part\Title;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasColumns;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Items in a box: blocks on a page, pieces in a display and in a cell. It
 * has a head with its title only when title() is written. It is the same
 * section in every place: columns in a box, where a grid is columns with
 * no box.
 *
 * Its body is a grid of CSS of as many columns as columns() says, on every
 * screen or from a screen, and of one column when it says none: its items
 * one under the other. Each item says how many columns it takes with
 * span(), the whole row with spanFull(), and where it begins with start().
 *
 * horizontalAlignment() places each item across its cell and sets the
 * alignment of its text, as a grid does: at the center or at the right an
 * item is as wide as what it holds, in a flush() section too, and never
 * wider than its cell; at the left, or with none written, it fills its
 * cell. An item that says its own stands at that side.
 * verticalAlignment() places what it holds in the height the section has
 * left and, where two items share a row, each in the height of its row.
 */
final readonly class SectionBlock extends Block implements Piece
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasColumns;
    use HasGap;
    use HasTitle;
    use StylesText;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?int> the columns of its body on every screen and from each screen written; null on every screen is one */
    public ByScreen $columns;

    /** @var ByScreen<?Size> the space between what it holds; null is its own */
    public ByScreen $gap;

    /** @var ByScreen<?Size> the size of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $weight;

    /** @var ByScreen<?HorizontalAlignment> where each item stands across its body, and the alignment of its text, which the text of its items inherits; null fills the body, with the alignment of its place */
    public ByScreen $horizontalAlignment;

    /**
     * @internal A project builds a section with the factory of its place: section().
     *
     * @param  list<mixed>  $items  at least one: blocks on a page, pieces in a display and in a cell
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $isFlush  whether its blocks fill its body from edge to edge
     * @param  ?Title  $title  its title, or null for a section with no head
     */
    public function __construct(
        public array $items,
        public bool $comesWithPage = false,
        public bool $isFlush = false,
        public ?Title $title = null,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
        /** @var ByScreen<?int> $columns */
        $columns = new ByScreen(null);
        $this->columns = $columns;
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
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->horizontalAlignment = $across;
    }

    /**
     * The blocks fill the body of the section from edge to edge: no padding
     * around them, and no frame and no corners of their own. With more than
     * one block, a line parts them. For blocks that have a frame of their
     * own, such as a table. Inside a display, where a section holds pieces
     * and they have no frame, it is refused.
     */
    public function flush(): self
    {
        return clone ($this, ['isFlush' => true]);
    }

    /**
     * The section in a cell, where it holds pieces only, drawn as a page
     * draws a section.
     */
    public function draw(): string
    {
        $layout = new PageLayout;
        // Refused here as on a page: columns under 1, an item wider than the section ever is.
        $layout->checkColumns($this->columns, $this->items, 'A cell', 'piece', 'section');

        $drawn = [];

        foreach ($this->items as $position => $item) {
            if ($item instanceof GridBlock) {
                throw GridBlock::notOfACell();
            }

            if (! $item instanceof Piece) {
                throw new LogicException("A section of a cell has, at position {$position}, ".Answered::describe($item).', which is not a piece. In a cell, a section holds pieces only: write $cell->text(...) for a text.');
            }

            $drawn[] = new HtmlString($item->draw());
        }

        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => [$layout->drawnSection($this, $drawn)]])->render();
    }
}
