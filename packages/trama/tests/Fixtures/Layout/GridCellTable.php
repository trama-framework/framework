<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;

/**
 * The customers, each cell a grid of one column with a picture over a text
 * wider than it: in the center in the first column, at the right in the
 * second, with no alignment in the third.
 */
final class GridCellTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->raw('name', fn (CellFactory $cell, Customer $customer): array => [
                $cell->grid(self::pair($cell, $customer))->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            $column->raw('email', fn (CellFactory $cell, Customer $customer): array => [
                $cell->grid(self::pair($cell, $customer))->horizontalAlignment(HorizontalAlignment::Right),
            ]),
            $column->raw('id', fn (CellFactory $cell, Customer $customer): array => [
                $cell->grid(self::pair($cell, $customer)),
            ]),
        ];
    }

    /** @return list<mixed> */
    private static function pair(CellFactory $cell, Customer $customer): array
    {
        return [
            $cell->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $cell->text($customer->name.' of the Acme Loom and Shuttle Company'),
        ];
    }
}
