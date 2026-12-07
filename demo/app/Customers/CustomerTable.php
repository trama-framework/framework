<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Screen\Form\FieldFactory;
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
            $column->text('group'),
        ];
    }
}
