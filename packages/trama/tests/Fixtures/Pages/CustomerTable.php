<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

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
            $column->text('billingAddress.city'),
            $column->text('group'),
        ];
    }
}
