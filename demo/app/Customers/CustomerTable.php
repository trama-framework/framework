<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

final class CustomerTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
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
