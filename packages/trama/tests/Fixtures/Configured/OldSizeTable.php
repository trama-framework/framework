<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A table written before config(): it says the size of its page in a method Trama no longer calls. */
final class OldSizeTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
        ];
    }

    public function pageSize(): int
    {
        return 10;
    }
}
