<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * Builds the columns of a table.
 */
final readonly class ColumnFactory
{
    public function text(string $name): TextColumn
    {
        return new TextColumn($name);
    }
}
