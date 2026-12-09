<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** Two selects whose options come from a source with small pages and from a source with no API. */
final class ChoicesTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('person')->optionsFrom(SmallPagesSource::class, value: 'id', label: 'label'),
            $field->select('region')->optionsFrom(HandGroupSource::class, value: 'id', label: 'label')->selected('south'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
        ];
    }
}
