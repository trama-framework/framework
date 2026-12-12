<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\VerticalAlignment;

/**
 * Items laid out in a grid: blocks of a page, values and pieces of a
 * display. The grid says how many columns it has from each screen
 * up; each item says how many it takes, and where it begins. Under the
 * smallest screen written, everything stacks, in the written order.
 */
final readonly class GridBlock extends Block
{
    /**
     * @internal A project builds a grid with the factory of its place: $block->grid() or $display->grid().
     *
     * @param  list<Block|Value|Piece>  $items  blocks on a page, values and pieces inside a display
     * @param  array<string, int>  $columns  the columns, by the key of the screen they apply from ('' for every screen)
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $stretches  whether each item takes the height of the tallest of its row
     * @param  VerticalAlignment  $verticalAlignment  where each item stands in the height of its row, when it does not stretch
     */
    public function __construct(
        public array $items,
        public array $columns = [],
        public bool $comesWithPage = false,
        public bool $stretches = false,
        public VerticalAlignment $verticalAlignment = VerticalAlignment::Top,
    ) {}

    /**
     * How many columns the grid has from that screen up, or on every
     * screen with no screen. Written several times, the widest that
     * applies wins; under the smallest written, the grid is one column.
     * Without it, a grid has as many equal columns as items, from
     * Screen::Medium.
     */
    public function columns(int $columns, ?Screen $from = null): self
    {
        return clone ($this, ['columns' => [...$this->columns, $from?->key() ?? '' => $columns]]);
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

    /**
     * Where each item stands in the height of its row, when it is shorter
     * than the row and does not stretch: at the top, the default, in the
     * middle or at the bottom.
     */
    public function verticalAlignment(VerticalAlignment $alignment): self
    {
        return clone ($this, ['verticalAlignment' => $alignment]);
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }

    /**
     * The columns of the grid by the key of the screen they apply from, as
     * written, or as many as items from Screen::Medium.
     *
     * @internal
     *
     * @return array<string, int>
     */
    public function resolvedColumns(): array
    {
        return $this->columns === [] ? [Screen::Medium->key() => max(1, count($this->items))] : $this->columns;
    }
}
