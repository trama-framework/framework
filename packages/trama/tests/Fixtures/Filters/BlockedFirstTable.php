<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers, filtered by name and by whether they are blocked, with "Blocked" selected when the screen opens. */
final class BlockedFirstTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name'),
            $field->select('blocked')
                ->options(['true' => 'Blocked', 'false' => 'Active'])
                ->selected('true'),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
            $column->text('billingAddress.city'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(5);

        return $config;
    }
}
