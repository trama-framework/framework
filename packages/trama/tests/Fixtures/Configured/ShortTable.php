<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The first six customers, and no way to another page: a short list on a page that is not about it. */
final class ShortTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(6);
        $config->pagination->withoutControls();

        return $config;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
        ];
    }
}
