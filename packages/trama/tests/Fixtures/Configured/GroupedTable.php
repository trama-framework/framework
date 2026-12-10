<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\GroupSource;

/**
 * The customers, filtered by their group, whose options are the groups the
 * API answers, the first of them chosen, and by a part of the name. The
 * filters apply as they change.
 */
final class GroupedTable extends Table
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
            $field->select('group')
                ->optionsFrom(GroupSource::class, value: 'id', label: 'label')
                ->searchable()
                ->selectedFirst(),
            $field->text('name'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
            $column->text('group'),
        ];
    }
}
