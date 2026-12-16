<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** A table that opens the page of a loom and forgets a value of its address. */
final class WrongLoomTable extends Table
{
    public function source(): string
    {
        return LoomSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
        ];
    }

    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        return $nextStep->openInPage(LoomPage::class, workshop: 'north');
    }
}
