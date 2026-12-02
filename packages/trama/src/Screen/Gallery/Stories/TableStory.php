<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * @internal
 */
final class TableStory extends Story
{
    public function __construct(private ColumnFactory $column) {}

    public function title(): string
    {
        return 'Table';
    }

    public function description(): string
    {
        return 'A list of records in columns. A column that is sortable shows a control in its header: the gallery sorts its own rows where an API would.';
    }

    public function cases(): array
    {
        return [
            StoryCase::table(
                'With rows',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                    $this->column->text('billingAddress.city')->sortable(),
                    $this->column->text('orders')->label('Orders placed')->sortable(),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'billingAddress' => ['city' => 'London'], 'orders' => 12],
                    ['id' => 2, 'name' => 'Grace Hopper', 'email' => 'grace@example.com', 'billingAddress' => ['city' => 'New York'], 'orders' => 7],
                    ['id' => 3, 'name' => 'Alan Turing', 'email' => 'alan@example.com', 'billingAddress' => ['city' => 'Manchester'], 'orders' => 21],
                    ['id' => 4, 'name' => 'Margaret Hamilton', 'email' => 'margaret@example.com', 'billingAddress' => ['city' => 'Boston'], 'orders' => 3],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'With no rows',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('email'),
                ],
                rows: [],
                emptyState: new EmptyStateViewData(
                    title: 'No customers yet',
                    description: 'Customers you create will show up here.',
                ),
            ),
        ];
    }
}
