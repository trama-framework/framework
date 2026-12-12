<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/**
 * The cities of the gallery as a table, for a story that places a table in a
 * section: its first five, with no way to another page.
 *
 * @internal
 */
final class GalleryCityTable extends Table
{
    public function source(): string
    {
        return GalleryCitySource::class;
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(5);
        $config->pagination->withoutControls();

        return $config;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->label('City'),
            $column->text('id')->label('In an address'),
        ];
    }
}
