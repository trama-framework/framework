<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryCitySource;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;

/**
 * @internal
 */
final class TableFiltersStory extends Story
{
    public function __construct(
        private ColumnFactory $column,
        private FieldFactory $field,
        private EmptyStateFactory $emptyState,
    ) {}

    public function title(): string
    {
        return 'Table filters';
    }

    public function description(): string
    {
        return 'A row of fields above a table: a text, a select, or a radio, drawn as buttons with buttons(). The fields and their buttons stand in one row, each the width it needs, and wrap to the next only when they do not fit. Nothing is asked while a field changes: "Apply" asks once, with every filter, and so does Enter in a text. "Clear" is there when a filter has a value. The gallery filters its own rows where an API would.';
    }

    public function cases(): array
    {
        $columns = fn () => [
            $this->column->text('name'),
            $this->column->text('email'),
            $this->column->text('status'),
        ];

        $empty = $this->emptyState->title('No customers yet', fn (TitleStyle $title) => $title->description('Customers you create will show up here.'));

        return [
            StoryCase::filteredTable(
                'A row of a fixed select, a select from a source with its line, and a text: one height',
                fn () => [
                    $this->field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
                    $this->field->select('city')->optionsFrom(GalleryCitySource::class, value: 'id', label: 'name')->searchable(),
                    $this->field->text('name'),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['blocked' => 'true'],
            ),
            StoryCase::filteredTable(
                'A select from a source whose labels the table writes with format(): the box and the list show them',
                fn () => [
                    $this->field->select('city')->optionsFrom(GalleryCitySource::class, value: 'id', label: 'name')->format(self::cityWithItsId(...))->searchable(),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['city' => 'lisbon'],
            ),
            StoryCase::filteredTable(
                'A radio drawn as buttons among the filters, its options in sight and one chosen, beside a text',
                fn () => [
                    $this->field->radio('blocked')->label('State')->options(['false' => 'Active', 'true' => 'Blocked'])->selected('false')->buttons(),
                    $this->field->text('name'),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['blocked' => 'false'],
            ),
            StoryCase::filteredTable(
                'Buttons among filters whose labels stand inside: on one line at the height of a select, their label read and not seen, the width they need',
                fn () => [
                    $this->field->radio('blocked')->label('State')->options(['false' => 'Active', 'true' => 'Blocked'])->selected('false')->buttons(),
                    $this->field->select('city')->optionsFrom(GalleryCitySource::class, value: 'id', label: 'name')->searchable(),
                    $this->field->text('name'),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['blocked' => 'false'],
                labelsInside: true,
            ),
            StoryCase::filteredTable(
                'The labels inside the fields: in place of an empty value, faded, and the (i) before the arrow',
                fn () => [
                    $this->field->select('blocked')->label('State')->options(['true' => 'Blocked', 'false' => 'Active']),
                    $this->field->select('city')->optionsFrom(GalleryCitySource::class, value: 'id', label: 'name')->searchable()->hint('The cities where Acme has a loom.'),
                    $this->field->text('name'),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['blocked' => 'true'],
                labelsInside: true,
            ),
            StoryCase::filteredTable(
                'Blank',
                fn () => [
                    $this->field->text('name'),
                    $this->field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
            ),
            StoryCase::filteredTable(
                'Filled',
                fn () => [
                    $this->field->text('name'),
                    $this->field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['name' => 'ha', 'blocked' => 'false'],
            ),
            StoryCase::filteredTable(
                'With no results',
                fn () => [
                    $this->field->text('name'),
                    $this->field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
                filterValues: ['name' => 'nobody'],
            ),
            StoryCase::filteredTable(
                'With an option that comes selected',
                fn () => [
                    $this->field->text('name'),
                    $this->field->select('blocked')
                        ->options(['true' => 'Blocked', 'false' => 'Active'])
                        ->selected('true'),
                ],
                $columns,
                rows: $this->rows(),
                emptyState: $empty,
            ),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        return [
            ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'blocked' => false, 'status' => 'Active'],
            ['id' => 2, 'name' => 'Grace Hopper', 'email' => 'grace@example.com', 'blocked' => false, 'status' => 'Active'],
            ['id' => 3, 'name' => 'Alan Turing', 'email' => 'alan@example.com', 'blocked' => true, 'status' => 'Blocked'],
            ['id' => 4, 'name' => 'Margaret Hamilton', 'email' => 'margaret@example.com', 'blocked' => false, 'status' => 'Active'],
            ['id' => 5, 'name' => 'Edsger Dijkstra', 'email' => 'edsger@example.com', 'blocked' => true, 'status' => 'Blocked'],
        ];
    }

    /** The label of a city with its id, as a project would write it with format(). */
    private static function cityWithItsId(GalleryCity $city): string
    {
        return "{$city->name} ({$city->id})";
    }
}
