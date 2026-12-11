<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;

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
        return 'A swatch: a small square of the colour the data gives, before the text of a value or of a cell, such as the colour of a label. The colour is written as an API writes it in hexadecimal, with or without "#". A colour that is null, or not written so, draws no swatch, and the text stays.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display: alone or with a badge; none for a colour not written in hexadecimal; a missing value keeps its dash', fn () => [
                $this->display->value('Label', 'bug')->swatch('d73a4a'),
                $this->display->value('Label', 'good first issue')->swatch('#7057ff'),
                $this->display->value('Label', 'done')->swatch('0e8a16')->badge(Color::Success),
                $this->display->value('Label', 'wontfix')->swatch('ffffff'),
                $this->display->value('Label', 'no colour')->swatch(null),
                $this->display->value('Label', null)->swatch('d73a4a'),
            ]),
            StoryCase::table(
                'In a column: the colour a function answers for each row, the labels of an issue tracker',
                fn () => [
                    $this->column->text('name')->swatch(self::labelColor(...)),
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
     * The colour of a label, as its tracker writes it, or null for one with none.
     *
     * @param  array{color: ?string}  $row
     */
    private static function labelColor(array $row): ?string
    {
        return $row['color'];
    }
}
