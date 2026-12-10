<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\Group;
use Trama\Tests\Fixtures\Data\GroupSource;

/**
 * The customers, their names written by the table from each row, and filtered
 * by a group whose options are written from each group the API answers. The
 * name sorts by its own name, and the group is sent by its id.
 */
final class FormattedTable extends Table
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
                ->format(fn (Group $group): string => "{$group->id} · {$group->label}")
                ->searchable()
                ->selectedFirst(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable()->format(fn (Customer $customer): string => mb_strtoupper($customer->name).' of '.$customer->billingAddress->city),
            $column->text('group'),
        ];
    }
}
