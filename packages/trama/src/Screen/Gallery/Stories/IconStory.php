<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * @internal
 */
final class IconStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Icon';
    }

    public function description(): string
    {
        return 'An icon in the place of the text of a value or of a cell, for a yes or no or a state, in the colour of the value. The text stays, for a screen reader. In a column, a function answers the icon and the colour of each row; null draws the text of that row.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display: at the size and in the colour of the value; null draws the text, and a missing value its dash', fn () => [
                $this->display->value('Verified', 'Yes')->icon(Icon::CheckCircle)->color(Color::Success)->size(Size::Large),
                $this->display->value('Blocked', 'No')->icon(Icon::XCircle)->color(Color::Danger)->size(Size::Large),
                $this->display->value('Two steps', 'Not asked')->icon(null),
                $this->display->value('Plan', null)->icon(Icon::Star),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar stands for the icon', fn (?GalleryCity $city) => [
                $this->display->value('Verified', $city?->name)->icon(Icon::CheckCircle)->color(Color::Success)->size(Size::Large),
            ]),
            StoryCase::table(
                'In a column: the icon and the colour a function answers for each row; null draws the text',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('state')
                        ->icon(fn (array $row): ?Icon => match ($row['state']) {
                            'paid' => Icon::CheckCircle,
                            'overdue' => Icon::ExclamationTriangle,
                            default => null,
                        })
                        ->color(fn (array $row): Color => match ($row['state']) {
                            'paid' => Color::Success,
                            'overdue' => Color::Danger,
                            default => Color::Muted,
                        }),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'state' => 'paid'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'state' => 'overdue'],
                    ['id' => 3, 'name' => 'Alan Turing', 'state' => 'draft'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }
}
