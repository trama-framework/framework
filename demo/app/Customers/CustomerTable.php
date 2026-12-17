<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

final class CustomerTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    /**
     * By a part of the name, and by whether the customer is blocked. The
     * list opens on the customers that are not: "Clear" shows them all.
     */
    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name'),
            $field->select('blocked')
                ->options(['true' => 'Blocked', 'false' => 'Active'])
                ->selected('false'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
            $column->text('email')->sortable(),
            $column->ref('group'),
            $column->boolean('blocked'),
        ];
    }

    /**
     * A click on a row opens the page of its customer in a slide-over, over
     * the list. The row is still a link to the page, for a new tab, and the
     * slide-over has one in its head.
     */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInSlideOver
    {
        return $nextStep->openInSlideOver(CustomerPage::class, id: $context->model->id);
    }

    /** Block or Unblock, whichever the customer of the row can have. After either, the list reloads. */
    public function rowActions(ActionFactory $action, DataContext $context): array
    {
        return [
            $action->use(BlockCustomerAction::class),
            $action->use(UnblockCustomerAction::class),
        ];
    }
}
