<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\DataContext;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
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
        ];
    }

    /** A click on a row opens the page of its customer. */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        return $nextStep->openInPage(CustomerPage::class, id: $context->model->id);
    }
}
