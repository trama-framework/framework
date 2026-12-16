<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** A table over a source that reads the address of its page. */
final class OwnedEventTable extends Table
{
    public function source(): string
    {
        return OwnedEventSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [$column->text('description')];
    }
}
