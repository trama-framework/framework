<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * The choices of a table, each with its default set. A table receives it in
 * config(), changes what it wants different, and returns it. The choices are
 * grouped by what they are about: the pages of the list, and its filters.
 */
final class TableConfig
{
    /** How the list is cut in pages, and whether the person moves between them. */
    public readonly TablePaginationConfig $pagination;

    /** When the filters of the table apply. */
    public readonly TableFiltersConfig $filters;

    public function __construct()
    {
        $this->pagination = new TablePaginationConfig;
        $this->filters = new TableFiltersConfig;
    }
}
