<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;

/**
 * One row of a table, as the view receives it: its cells already drawn, in the
 * order of the columns.
 */
final readonly class RowViewData
{
    /**
     * @param  list<Htmlable>  $cells
     * @param  list<string>  $alignments  the classes of where the content of each cell stands, in the height of the row and across the cell, in the order of the cells; empty at the top and at the left
     */
    public function __construct(
        public string $key,
        public array $cells,
        public array $alignments = [],
    ) {}
}
