<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\GroupSource;

/** A second table whose select asks the same source the same thing, with nothing chosen: one call is shared. */
final class SameGroupsTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('group')->optionsFrom(GroupSource::class, value: 'id', label: 'label'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
        ];
    }
}
