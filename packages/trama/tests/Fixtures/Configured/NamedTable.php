<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers, filtered by one of them, chosen in a list the customers themselves are: Ada comes selected. */
final class NamedTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('name')->optionsFrom(CustomerSource::class, value: 'name', label: 'name')->selected('Ada Lovelace'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
        ];
    }
}
