<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Data\SortDirection;
use Trama\Screen\Part\TitleViewData;

/**
 * What the skeleton of a table receives: the header and the filters it will
 * have, and how many grey rows stand in for its records.
 *
 * @internal
 */
final readonly class TableSkeletonViewData
{
    /**
     * @param  list<array{label: Htmlable, classes: string, sortable: bool, sorted: ?SortDirection}>  $columns  a sortable column is drawn with its arrow, as it will be, the one the list starts sorted by in its direction
     * @param  list<string>  $filters  the label of each filter
     * @param  bool  $footer  whether the controls of the pages will be under the rows
     * @param  string  $loading  what a reader of the screen hears while the table loads
     * @param  bool  $labelsInside  whether the labels of the filters stand inside their boxes, and none above
     * @param  bool  $actions  whether "Apply" will stand under the filters
     */
    public function __construct(
        public array $columns,
        public int $rows,
        public array $filters,
        public bool $footer,
        public string $loading,
        public bool $labelsInside = false,
        public bool $actions = false,
        public string $verticalAlignment = '',
        public ?TitleViewData $title = null,
    ) {}
}
