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
     * @param  string  $classes  the classes of the row after its own, each with a space before it: the ones of a row that opens a page, or the empty text
     * @param  string  $label  for a row that opens a page: the attribute that gives what its first cell holds the id its link is named by, as HTML already escaped; the empty text otherwise
     * @param  list<string>  $links  for a row that opens a page: the link laid over each cell, in the order of the cells, as HTML already escaped; none for a row that opens nothing
     */
    public function __construct(
        public string $key,
        public array $cells,
        public array $alignments = [],
        public string $classes = '',
        public string $label = '',
        public array $links = [],
    ) {}
}
