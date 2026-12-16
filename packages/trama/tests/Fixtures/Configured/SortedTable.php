<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Closure;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\ConfiguredCustomerSource;

/**
 * The customers, through a source whose choices a test writes, sortable by
 * their name and by when they were created. Its own choices are the ones a
 * test writes in the configuration "sorted-table".
 */
final class SortedTable extends Table
{
    public function source(): string
    {
        return ConfiguredCustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
            $column->dateTime('createdAt')->sortable(),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $configure = config('sorted-table');

        return $configure instanceof Closure ? $configure($config) : $config;
    }
}
