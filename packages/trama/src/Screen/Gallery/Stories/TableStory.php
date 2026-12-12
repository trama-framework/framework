<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Illuminate\Support\Str;
use Trama\Screen\Color;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;

/**
 * @internal
 */
final class TableStory extends Story
{
    public function __construct(
        private ColumnFactory $column,
        private EmptyStateFactory $emptyState,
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
            ),
            StoryCase::table(
                'Texts the table writes from the row with format(): a cut, a join, and a missing one as a short dash',
                fn () => [
                    $this->column->text('name')->format(self::nameAndCity(...)),
                    $this->column->text('note')->format(self::noteCut(...)),
                    $this->column->badge('state', fn (GalleryRow $row): Color => $row->text('state') === 'open' ? Color::Success : Color::Muted)->format(self::state(...)),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'billingAddress' => ['city' => 'London'], 'note' => 'Wants the loom delivered before the end of the month', 'state' => 'open'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'billingAddress' => ['city' => 'New York'], 'note' => null, 'state' => 'closed'],
                ],
            ),
            StoryCase::table(
                'In numbered pages',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                    $this->column->text('orders')->label('Orders placed')->sortable(),
                ],
                rows: $this->manyRows(),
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
            ),
            StoryCase::table(
                'Pages whose size the person chooses',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                ],
                rows: $this->manyRows(),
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
                emptyState: $this->emptyState->title('No customers yet', fn (TitleStyle $title) => $title->icon(Icon::Users)->description('Customers you create will show up here.')),
            ),
            StoryCase::table(
                'With no rows, and only a title',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('email'),
                ],
                rows: [],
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
     */
    private static function nameAndCity(GalleryRow $row): string
    {
        return "{$row->text('name')} ({$row->text('billingAddress.city')})";
    }

    /**
     * A note cut to a few words, or nothing for a row with none.
     */
    private static function noteCut(GalleryRow $row): ?string
    {
        $note = $row->text('note');

        return $note === null ? null : Str::limit($note, 24);
    }

    /**
     * A state with a capital.
     */
    private static function state(GalleryRow $row): string
    {
        return ucfirst($row->text('state') ?? '');
    }
}
