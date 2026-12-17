<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\UsedAction;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Texts;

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
     * @return class-string<Source<covariant Model>>
     */
    abstract public function source(): string;

    /**
     * What is shown: the columns, in the order they are drawn.
     *
     * @return list<Column<object>>
     */
    abstract public function columns(ColumnFactory $column): array;

    /**
     * The filters of the list: a row of fields above the table, applied
     * together on a button and kept in the address of the page. A filter is
     * a text or a select with a fixed list, and each travels to the source
     * under its own name. A select may have an option that comes selected,
     * with selected(). Without this method, the table has no filters.
     *
     * @return list<Field<object>>
     */
    public function filters(FieldFactory $field): array
    {
        return [];
    }

    /**
     * The choices of the table: how many records a page has, whether the
     * person moves between pages, and when the filters apply. It receives
     * them with every default set, and returns them with what differs
     * changed. The default changes nothing.
     */
    public function config(TableConfig $config): TableConfig
    {
        return $config;
    }

    /**
     * Where a click on a row leads. The row is $context->model. Answering
     * $nextStep->openInPage() makes each row a link to that page, with the
     * values of its address written by name:
     * $nextStep->openInPage(CustomerPage::class, id: $context->model->id).
     * Answering openInModal() or openInSlideOver() opens the same page over
     * the list; the row is still a link to the page, for a new tab. It is
     * asked once for each row drawn. Without this method, a click on a row
     * does nothing.
     *
     * @param  DataContext<Model>  $context
     */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage|OpenInModal|OpenInSlideOver|DoNothing
    {
        return $nextStep->doNothing();
    }

    /**
     * The actions of a row, drawn at its end, in the order written:
     * $action->use(BlockCustomerAction::class), $action->link(...). The row
     * is $context->model, and the method is asked once for each row drawn,
     * so the list may differ from one row to another; an action is there
     * when its visible() says so, for that row, and again when it runs.
     * After an action that stays, the table reloads. The default is none.
     *
     * @param  DataContext<Model>  $context
     * @return list<UsedAction|LinkAction>
     */
    public function rowActions(ActionFactory $action, DataContext $context): array
    {
        return [];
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
        return $emptyState->title(Texts::of('trama::table.empty_state.title'));
    }
}
