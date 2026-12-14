<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Closure;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;

/**
 * The customers, each cell written by a test, in the configuration
 * "layout-cell", as a function of the cell factory, the customer and the
 * name of the column: "name", "email" or "id".
 */
final class ConfiguredCellTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return array_map(
            static fn (string $name): mixed => $column->raw($name, static function (CellFactory $cell, Customer $customer) use ($name): array {
                $pieces = config('layout-cell');

                return $pieces instanceof Closure ? (array) $pieces($cell, $customer, $name) : [];
            }),
            ['name', 'email', 'id'],
        );
    }
}
