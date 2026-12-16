<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use LogicException;

/**
 * A column refused what it read from a row, or what its function answered.
 * It says the column and not the table, which it does not know: the table
 * says its own name where it draws its columns.
 *
 * @internal
 */
final class ColumnException extends LogicException
{
    /** The same refusal, said by the table that has the column: "The table [App\Orders\OrderTable]: the column [total] reads ...". */
    public function ofTheTable(string $tableClass): LogicException
    {
        return new LogicException("The table [{$tableClass}]: ".lcfirst($this->getMessage()), previous: $this);
    }
}
