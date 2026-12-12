<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Illuminate\Support\Str;
use Trama\Screen\Color;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * @internal
 */
final class TableStory extends Story
{
    public function __construct(
        private ColumnFactory $column,
        private IconRenderer $icons,
    ) {}

    public function title(): string
    {
        return 'Table';
    }

    public function description(): string
    {
        return 'A list of records in columns. A column that is sortable shows a control in its header, and a list cut in pages shows numbers and a total, or previous and next, by what its API answers. The gallery sorts and cuts its own rows where an API would.';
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
                'Texts the table writes from the row with format(): a cut, a join, and a missing one as a short dash',
                fn () => [
                    $this->column->text('name')->format(self::nameAndCity(...)),
                    $this->column->text('note')->format(self::noteCut(...)),
                    $this->column->badge('state', fn (array $row): Color => $row['state'] === 'open' ? Color::Success : Color::Muted)->format(self::state(...)),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'billingAddress' => ['city' => 'London'], 'note' => 'Wants the loom delivered before the end of the month', 'state' => 'open'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'billingAddress' => ['city' => 'New York'], 'note' => null, 'state' => 'closed'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'In numbered pages',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                    $this->column->text('orders')->label('Orders placed')->sortable(),
                ],
                rows: $this->manyRows(),
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
                pageSize: 5,
            ),
            StoryCase::table(
                'A column that wraps: a long title breaks in lines',
                fn () => [
                    $this->column->text('title')->wrap(),
                    $this->column->text('state'),
                ],
                rows: [
                    ['id' => 1, 'title' => 'Free the shuttle before each pass, so the thread does not catch on the long runs of the north workshop', 'state' => 'Open'],
                    ['id' => 2, 'title' => 'Try a wider warp', 'state' => 'Draft'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'Pages whose size the person chooses',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                ],
                rows: $this->manyRows(),
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
                pageSize: 5,
                sizes: [5, 10, 25],
            ),
            StoryCase::table(
                'In pages by cursor',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('email'),
                ],
                rows: $this->manyRows(),
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
                pageSize: 5,
                byCursor: true,
            ),
            StoryCase::table(
                'Without controls of its pages',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('email'),
                ],
                rows: $this->manyRows(),
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
                pageSize: 4,
                controls: false,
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
                    icon: $this->icons->render(Icon::Users, IconSize::Large),
                ),
            ),
            StoryCase::table(
                'With no rows, and only a title',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('email'),
                ],
                rows: [],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'A number at the right of its cells, and its head at the right too: a column aligns its cells, and its label aligns the head',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('orders')->horizontalAlignment(HorizontalAlignment::Right)
                        ->label('Orders placed', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right)),
                    $this->column->badge('state')->color(Color::Success)->horizontalAlignment(HorizontalAlignment::Center),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'orders' => 12, 'state' => 'Active'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'orders' => 7, 'state' => 'Active'],
                    ['id' => 3, 'name' => 'Alan Turing', 'orders' => 1204, 'state' => 'Active'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }

    /**
     * Enough rows for several pages, the same every time.
     *
     * @return list<array<string, mixed>>
     */
    private function manyRows(): array
    {
        $first = ['Edsger', 'Barbara', 'Donald', 'Katherine', 'Dennis', 'Radia', 'Linus', 'Frances'];
        $last = ['Dijkstra', 'Liskov', 'Knuth', 'Johnson', 'Ritchie', 'Perlman'];
        $rows = [];

        foreach (range(0, 46) as $index) {
            $name = $first[$index % 8].' '.$last[$index % 6];

            $rows[] = [
                'id' => 100 + $index,
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
                'orders' => ($index * 7) % 23,
            ];
        }

        return $rows;
    }

    /**
     * A name with its city, as a project would write it with format().
     *
     * @param  array{name: string, billingAddress: array{city: string}}  $row
     */
    private static function nameAndCity(array $row): string
    {
        return "{$row['name']} ({$row['billingAddress']['city']})";
    }

    /**
     * A note cut to a few words, or nothing for a row with none.
     *
     * @param  array{note: ?string}  $row
     */
    private static function noteCut(array $row): ?string
    {
        return $row['note'] === null ? null : Str::limit($row['note'], 24);
    }

    /**
     * A state with a capital.
     *
     * @param  array{state: string}  $row
     */
    private static function state(array $row): string
    {
        return ucfirst($row['state']);
    }
}
