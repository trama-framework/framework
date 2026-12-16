<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/** A table whose rows open the page of their loom, but for a retired one, which opens nothing. */
final class LoomTable extends Table
{
    public function source(): string
    {
        return LoomSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name'),
            $column->text('workshop'),
        ];
    }

    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage|DoNothing
    {
        $loom = $context->model;

        if (! $loom instanceof Loom || $loom->name === 'retired') {
            return $nextStep->doNothing();
        }

        return $nextStep->openInPage(LoomPage::class, workshop: $loom->workshop, loom: $loom->name);
    }
}
