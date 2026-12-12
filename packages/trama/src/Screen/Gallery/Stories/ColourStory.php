<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\VerticalAlignment;

/**
 * @internal
 */
final class ColourStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Colour';
    }

    public function description(): string
    {
        return 'A swatch: a small square of the colour the data gives, in a row before a text, in a display or in a cell, such as the colour of a label. The colour is written as an API writes it in hexadecimal, with or without "#". A colour that is null, or not written so, draws no swatch, and the text stays.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display: alone or with a badge; none for a colour not written in hexadecimal; a missing value keeps its dash', fn () => [
                $this->display->row([$this->display->swatch('d73a4a'), $this->display->text('bug')])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
                $this->display->row([$this->display->swatch('#7057ff'), $this->display->text('good first issue')])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
                $this->display->row([$this->display->swatch('0e8a16'), $this->display->badge('done', Color::Success)])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
                $this->display->row([$this->display->swatch('ffffff'), $this->display->text('wontfix')])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
                $this->display->row([$this->display->swatch(null), $this->display->text('no colour')])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
                $this->display->row([$this->display->swatch('d73a4a'), $this->display->text(null)])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small)->label('Label'),
            ]),
            StoryCase::table(
                'In a column: the colour a function answers for each row, the labels of an issue tracker',
                fn () => [
                    $this->column->raw('name', self::label(...)),
                    $this->column->text('description'),
                ],
                rows: [
                    ['id' => 1, 'name' => 'bug', 'color' => 'd73a4a', 'description' => 'Something is not working'],
                    ['id' => 2, 'name' => 'enhancement', 'color' => 'a2eeef', 'description' => 'New feature or request'],
                    ['id' => 3, 'name' => 'good first issue', 'color' => '7057ff', 'description' => 'Good for newcomers'],
                    ['id' => 4, 'name' => 'no colour', 'color' => null, 'description' => 'A label whose colour is not known'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }

    /**
     * A label of a tracker in a row with the swatch of its colour, or none for a label with no colour.
     *
     * @param  array{name: string, color: ?string}  $row
     * @return list<Piece>
     */
    private static function label(CellFactory $cell, array $row): array
    {
        return [
            $cell->row([$cell->swatch($row['color']), $cell->text($row['name'])])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
        ];
    }
}
