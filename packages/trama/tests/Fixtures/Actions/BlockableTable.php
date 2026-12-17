<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Closure;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;

/**
 * Customers, each with Block or Unblock at the end of its row, opened in a
 * slide-over by a click on the row. A test may write other actions, in the
 * configuration "actions-of-a-row".
 */
final class BlockableTable extends Table
{
    public function source(): string
    {
        return BlockableSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [$column->text('name'), $column->boolean('blocked')];
    }

    public function rowActions(ActionFactory $action, DataContext $context): array
    {
        $written = config('actions-of-a-row');

        return $written instanceof Closure ? $written($action, $context) : [
            $action->use(BlockAction::class),
            $action->use(UnblockAction::class),
        ];
    }

    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInSlideOver
    {
        return $nextStep->openInSlideOver(OneCustomerPage::class, id: $context->model->id);
    }
}
