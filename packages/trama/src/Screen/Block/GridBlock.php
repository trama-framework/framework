<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\VerticalAlignment;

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
    use AlignsAcross;
    use AlignsInHeight;

    /** @var ByScreen<VerticalAlignment> where each item stands in the height of its row, when it does not stretch */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?int> the columns on every screen and from each screen written; null on every screen is one */
    public ByScreen $columns;

    /** @var ByScreen<HorizontalAlignment> the alignment of the text of its items, which they inherit */
    public ByScreen $horizontalAlignment;

    /**
     * @internal A project builds a grid with the factory of its place: $block->grid(), $display->grid() or $cell->grid().
     *
     * @param  list<mixed>  $items  blocks on a page, values and pieces inside a display, pieces in a cell
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $stretches  whether each item takes the height of the tallest of its row
     */
    public function __construct(
        public array $items,
        public bool $comesWithPage = false,
        public bool $stretches = false,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        /** @var ByScreen<?int> $columns */
        $columns = new ByScreen(null);
        /** @var ByScreen<HorizontalAlignment> $across */
        $across = new ByScreen(HorizontalAlignment::Left);
        $this->verticalAlignment = $alignment;
        $this->columns = $columns;
        $this->horizontalAlignment = $across;
    }

    /**
     * How many columns the grid has on every screen with no screen
     * (grid-cols-n), or from that screen up (md:grid-cols-n). Written several
     * times, the widest screen that applies wins. Without it, a grid has as
     * many equal columns as items, from Screen::Medium, and one under it.
     */
    public function columns(int $columns, ?Screen $from = null): self
    {
        return clone ($this, ['columns' => $this->columns->at($columns, $from)]);
    }

    /**
     * Each item takes the height of the tallest of its row. What grows is
     * what has a frame, a section, a table, a display or a stack; a value
     * looks the same. By default each item has the height of what it holds.
     */
    public function stretch(): self
    {
        return clone ($this, ['stretches' => true]);
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }

    /**
     * The columns of the grid as written, or, with none written, as many as
     * items from Screen::Medium.
     *
     * @internal
     *
     * @return ByScreen<?int>
     */
    public function resolvedColumns(): ByScreen
    {
        return $this->columns->written() === [] ? $this->columns->at(max(1, count($this->items)), Screen::Medium) : $this->columns;
    }

    /**
     * The grid in a cell, where it holds pieces only, drawn as a page draws
     * a grid.
     */
    public function draw(): string
    {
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

        return view($view, ['blocks' => [(new PageLayout)->drawnGrid($this, $contents)]])->render();
    }
}
