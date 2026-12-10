<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers, each column placing its cell at another height: the name at the top, the city in the middle, the group at the bottom. */
final class AlignedTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
            $column->text('billingAddress.city')->verticalAlignment(VerticalAlignment::Center),
            $column->text('group')->verticalAlignment(VerticalAlignment::Bottom),
        ];
    }
}
