<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

/**
 * What the view of the blocks of a page receives for a grid: its classes and
 * the custom properties of its columns at each width, and its items, each in
 * its cell.
 *
 * @internal
 */
final readonly class GridViewData
{
    /**
     * @param  string  $classes  the classes of the grid: the widths it has columns from, stretch and alignment
     * @param  string  $style  the custom properties of the columns at each width
     * @param  list<GridItemViewData>  $items
     */
    public function __construct(
        public string $classes,
        public string $style,
        public array $items,
    ) {}
}
