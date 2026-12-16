<?php

declare(strict_types=1);

namespace App\Events;

use Trama\Screen\Part\TitleStyle;
use Trama\Data\DataContext;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

final class EventTable extends Table
{
    public function source(): string
    {
        return EventSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('description')->label('What happened'),
            $column->ref('customer'),
            $column->dateTime('happenedAt')->label('When'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(20);

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('Nothing happened yet', fn (TitleStyle $title) => $title->icon(Icon::Clock)->description('What happens to customers will show up here.'));
    }
}
