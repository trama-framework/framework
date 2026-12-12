<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Items laid out in a grid: blocks of a page, values and pieces of a
 * display, pieces of a cell. It behaves as a grid of CSS does: columns(n) on
 * every screen, as grid-cols-n, and columns(n, from: Screen::Medium) from
 * that screen up, as md:grid-cols-n; each item says how many columns it
 * takes and where it begins the same way. Under the smallest screen written,
 * a grid with no columns on every screen is one column, its items in the
 * written order.
 */
final readonly class GridBlock extends Block implements Piece
{
    use AlignsInHeight;
    use HasGap;
    use StylesText;

    /** @var ByScreen<VerticalAlignment> where each item stands in the height of its row, when it does not stretch */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?int> the columns on every screen and from each screen written; null on every screen is one */
    public ByScreen $columns;

    /** @var ByScreen<?HorizontalAlignment> the alignment of the text of its items, which they inherit */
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
     * @internal A project builds a grid with the factory of its place: $block->grid(), $display->grid() or $cell->grid().
     *
     * @param  list<mixed>  $items  blocks on a page, values and pieces inside a display, pieces in a cell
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
     * How many columns the grid has on every screen with no screen
     * (grid-cols-n), or from that screen up (md:grid-cols-n). Written several
     * times, the widest screen that applies wins. Without it, a grid has one
     * column, as a grid of CSS with no template.
     */
    public function columns(int $columns, ?Screen $from = null): self
    {
        return clone ($this, ['columns' => $this->columns->at($columns, $from)]);
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }

    /**
     * The grid in a cell, where it holds pieces only, drawn as a page draws
     * a grid.
     */
    public function draw(): string
    {
        $layout = new PageLayout;
        // Refused here as on a page: columns under 1, an item wider than the grid ever is.
        $layout->checkGrid($this, 'A cell', 'piece');

        $contents = [];

        foreach ($this->items as $position => $item) {
            if (! $item instanceof Piece) {
                $kind = match (true) {
                    is_string($item) => 'a string',
                    $item instanceof Htmlable => 'HTML (an Htmlable)',
                    default => 'a '.get_debug_type($item),
                };

                throw new LogicException("A grid of a cell has, at position {$position}, {$kind}, which is not a piece. In a cell, a grid holds pieces only: write \$cell->text(...) for a text.");
            }

            $contents[] = new HtmlString($item->draw());
        }

        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => [$layout->drawnGrid($this, $contents)]])->render();
    }
}
