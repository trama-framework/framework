<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A column whose function answers a number, where it answers a text. */
final class NumberAnsweredTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name', fn (Customer $customer): int => mb_strlen($customer->name)),
        ];
    }
}
