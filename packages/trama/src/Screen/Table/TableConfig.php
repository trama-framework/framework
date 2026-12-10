<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * The choices of a table, each with its default set. A table receives it in
 * config(), changes what it wants different, and returns it. The choices are
 * grouped by what they are about: what the table puts in the call to its
 * source, the pages the person sees, and its filters.
 */
final class TableConfig
{
    /** What the table puts in the call to its source: the size of a page, and the order the list starts in. */
    public readonly TableRequestConfig $request;

    /** The pages the person sees: whether they move between them, and the sizes they may choose. */
    public readonly TablePaginationConfig $pagination;

    /** When the filters of the table apply. */
    public readonly TableFiltersConfig $filters;

    public function __construct()
    {
        $this->request = new TableRequestConfig;
        $this->pagination = new TablePaginationConfig;
        $this->filters = new TableFiltersConfig;
    }
}
