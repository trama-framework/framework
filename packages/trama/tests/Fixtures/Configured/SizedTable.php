<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Closure;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/**
 * The customers, with a filter of the name, in pages whose sizes the person
 * may choose. What config() says is what a test writes, in the configuration
 * "sized-table", as a function of the configuration of the table; and the
 * source is "sized-source", the customers when a test says none.
 */
final class SizedTable extends Table
{
    public function source(): string
    {
        /** @var class-string */
        return config('sized-source', CustomerSource::class);
    }

    public function filters(FieldFactory $field): array
    {
        return [$field->text('name')];
    }

    public function columns(ColumnFactory $column): array
    {
        return [$column->text('name')->sortable()];
    }

    public function config(TableConfig $config): TableConfig
    {
        $written = config('sized-table');

        if ($written instanceof Closure) {
            return $written($config);
        }

        $config->request->pageSize(10);
        $config->pagination->sizes([10, 25, 50]);

        return $config;
    }
}
