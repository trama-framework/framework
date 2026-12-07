<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** A list filtered by a name that the contract of its API hides in a query. */
final class HiddenNameTable extends Table
{
    public function source(): string
    {
        return HiddenNameSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('label'),
        ];
    }
}
