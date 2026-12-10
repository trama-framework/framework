<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers again, in pages of 2 the person may make 3: the second table of a page, with names of its own in the address. */
final class SizedTwinTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [$column->text('name')];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(2);
        $config->pagination->sizes([2, 3]);

        return $config;
    }
}
