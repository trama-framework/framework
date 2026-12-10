<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers, filtered by a part of the name and by whether they are blocked, a searchable list, applied as they change. */
final class ChangingTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(5);
        $config->filters->applyOnChange();

        return $config;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name'),
            $field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active'])->searchable(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
        ];
    }
}
