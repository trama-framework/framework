<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** The same looms in a table that does not say where a click on a row leads. */
final class PlainLoomTable extends Table
{
    public function source(): string
    {
        return LoomSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
            $column->text('workshop'),
        ];
    }
}
