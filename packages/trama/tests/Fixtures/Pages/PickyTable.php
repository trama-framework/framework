<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

final class PickyTable extends Table
{
    public function source(): string
    {
        return PickySource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('label'),
        ];
    }
}
