<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\GroupSource;

final class GroupTable extends Table
{
    public function source(): string
    {
        return GroupSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('label'),
        ];
    }
}
