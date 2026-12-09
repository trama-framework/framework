<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers of the shop with one filter, a select whose options are the customers a source answers: to measure what such a select weighs. */
final class ShopChosenTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('name')->optionsFrom(CustomerSource::class, value: 'name', label: 'name')->searchable(),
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
