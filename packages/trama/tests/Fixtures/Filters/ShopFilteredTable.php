<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers of the shop with two filters, a text and a select: the table of the shop, to measure what its filters weigh. */
final class ShopFilteredTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name'),
            $field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
        ];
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
