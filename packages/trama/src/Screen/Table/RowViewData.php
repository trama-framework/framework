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
     */
    public function __construct(
        public string $key,
        public array $cells,
    ) {}
}
