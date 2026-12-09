<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/**
 * The cities of the gallery as a table, for a story that places a table in a
 * section. The gallery draws it with the first page its source answers.
 *
 * @internal
 */
final class GalleryCityTable extends Table
{
    public function source(): string
    {
        return GalleryCitySource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->label('City'),
            $column->text('id')->label('In an address'),
        ];
    }
}
