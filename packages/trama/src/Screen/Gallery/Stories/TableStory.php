<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use DateTimeImmutable;
use Illuminate\Support\Str;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Ref;
use Trama\Screen\Color;
use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\Icon;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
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
                    $this->column->number('orders')->label('Orders placed')->sortable(),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'billingAddress' => ['city' => 'London'], 'orders' => 12],
                    ['id' => 2, 'name' => 'Grace Hopper', 'email' => 'grace@example.com', 'billingAddress' => ['city' => 'New York'], 'orders' => 7],
                    ['id' => 3, 'name' => 'Alan Turing', 'email' => 'alan@example.com', 'billingAddress' => ['city' => 'Manchester'], 'orders' => 21],
                    ['id' => 4, 'name' => 'Margaret Hamilton', 'email' => 'margaret@example.com', 'billingAddress' => ['city' => 'Boston'], 'orders' => 3],
                ],
            ),
            StoryCase::table(
                'The function of a column, its second argument: it receives the row and answers the text shown, a join, a cut, a number with its decimals, other words, a date its own way; a missing one is a short dash',
                fn () => [
                    $this->column->text('name', self::nameAndCity(...)),
                    $this->column->text('note', self::noteCut(...)),
                    $this->column->number('total', self::totalWithItsDecimals(...)),
                    $this->column->boolean('paid', fn (GalleryRow $row): string => $row->isTrue('paid') ? 'Paid' : 'Waiting'),
                    $this->column->date('dueDate', self::dueDay(...)),
                    $this->column->badge('state', fn (GalleryRow $row): Color => $row->text('state') === 'Open' ? Color::Success : Color::Muted),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'billingAddress' => ['city' => 'London'], 'note' => 'Wants the loom delivered before the end of the month', 'total' => 2409.5, 'paid' => true, 'dueDate' => new DateTimeImmutable('2026-12-14'), 'state' => 'Open'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'billingAddress' => ['city' => 'New York'], 'note' => null, 'total' => 120, 'paid' => false, 'dueDate' => null, 'state' => 'Closed'],
                ],
            ),
            StoryCase::table(
                'In numbered pages',
                fn () => [
                    $this->column->text('name')->sortable(),
                    $this->column->text('email'),
                    $this->column->number('orders')->label('Orders placed')->sortable(),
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
                    $this->column->number('orders')->horizontalAlignment(HorizontalAlignment::Right)
                        ->label('Orders placed', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right)),
                    $this->column->badge('state')->color(Color::Success)->horizontalAlignment(HorizontalAlignment::Center),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'orders' => 12, 'state' => 'Active'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'orders' => 7, 'state' => 'Active'],
                    ['id' => 3, 'name' => 'Alan Turing', 'orders' => 1204, 'state' => 'Active'],
                ],
            ),
            StoryCase::table(
                'A column of each type of value, as its type writes it: a text, a number, true or false, a day, a day and its hour, a reference; and an absent value as a short dash',
                fn () => [
                    $this->column->text('number'),
                    $this->column->number('total'),
                    $this->column->boolean('paid'),
                    $this->column->date('dueDate'),
                    $this->column->dateTime('createdAt'),
                    $this->column->ref('customer'),
                ],
                rows: [
                    ['id' => 1, 'number' => 'A-1042', 'total' => 2409.5, 'paid' => true, 'dueDate' => new DateTimeImmutable('2026-12-14'), 'createdAt' => new DateTimeImmutable('2026-11-30 07:45'), 'customer' => new Ref('7', 'Acme Ltd')],
                    ['id' => 2, 'number' => 'A-1043', 'total' => 120, 'paid' => false, 'dueDate' => new DateTimeImmutable('2027-01-02'), 'createdAt' => new DateTimeImmutable('2026-12-01 16:20'), 'customer' => new Ref('9', 'Loom and Sons')],
                    ['id' => 3, 'number' => null, 'total' => null, 'paid' => null, 'dueDate' => null, 'createdAt' => null, 'customer' => null],
                ],
            ),
            StoryCase::tableThatOpens(
                'Rows that open a page: each row is a link, and a click anywhere on it opens the page of its city, with the value of its address written by name',
                $this->onRowClick(...),
                fn () => [
                    $this->column->text('name')->label('City'),
                    $this->column->text('country'),
                    $this->column->number('looms'),
                ],
                rows: [
                    ['id' => 'lisbon', 'name' => 'Lisbon', 'country' => 'Portugal', 'looms' => 12],
                    ['id' => 'manchester', 'name' => 'Manchester', 'country' => 'United Kingdom', 'looms' => 31],
                    ['id' => 'turin', 'name' => 'Turin', 'country' => 'Italy', 'looms' => 8],
                ],
            ),
        ];
    }

    /**
     * Where a click on a row leads, as a table writes it: the page of the
     * city of the row, whose route is "/cities/{city}".
     *
     * @param  DataContext<Model>  $context
     */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        return $nextStep->openInPage(GalleryCityPage::class, city: $context->model->id ?? '');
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
     * A name with its city, as a project would write it in the function of a column.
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
     * A total with its separators and two decimals, as a project would write it with number_format().
     */
    private static function totalWithItsDecimals(GalleryRow $row): ?string
    {
        $total = $row['total'];

        return is_int($total) || is_float($total) ? number_format($total, 2) : null;
    }

    /**
     * The day something is due, written the way of the project, or nothing for a row with none.
     */
    private static function dueDay(GalleryRow $row): ?string
    {
        $due = $row['dueDate'];

        return $due instanceof DateTimeImmutable ? $due->format('d/m/Y') : null;
    }
}
