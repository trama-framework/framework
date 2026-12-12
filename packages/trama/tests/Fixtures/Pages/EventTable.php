<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\EventSource;

/** A table with a page size and an empty state of its own, over a list paginated by cursor. */
final class EventTable extends Table
{
    public function source(): string
    {
        return EventSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('description'),
            $column->text('customer'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(10);

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title("Nothing happened yet, {$context->session?->user->name}", fn (TitleStyle $title) => $title->icon(Icon::Clock)->description('What happens to customers will show up here.'));
    }
}
