<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** A table whose rows open the page of their loom, and whose workshop is a text that leads to the page about the looms. */
final class LinkedLoomTable extends Table
{
    public function source(): string
    {
        return LoomSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
            $column->text('workshop')->link(AboutPage::class),
        ];
    }

    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        $loom = $context->model;

        return $nextStep->openInPage(LoomPage::class, workshop: $loom instanceof Loom ? $loom->workshop : '', loom: $loom instanceof Loom ? $loom->name : '');
    }
}
