<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;

/**
 * One list of records, extended by a project: where the rows come from and
 * what is shown of each.
 *
 * A table is placed in a page as a block, and does not depend on a resource.
 */
abstract class Table
{
    /**
     * The source that gives the rows.
     *
     * @return class-string<Source<Model>>
     */
    abstract public function source(): string;

    /**
     * What is shown: the columns, in the order they are drawn.
     *
     * @return list<Column<object>>
     */
    abstract public function columns(ColumnFactory $column): array;

    /**
     * How many records a page has. The source is asked for pages of this
     * size, and the person does not change it on the screen.
     */
    public function pageSize(): int
    {
        return 25;
    }

    /**
     * What appears when there are no records at all: a title, and optionally
     * a description and an icon. Without this method, a title in the language
     * of the application: "No records found.".
     *
     * @param  DataContext<Model>  $context
     */
    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        $title = trans('trama::table.empty_state.title');

        return $emptyState->title(is_string($title) ? $title : 'No records found.');
    }
}
