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
final class BadgeStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Badge';
    }

    public function description(): string
    {
        return 'A short text in a small rounded label, on a background of its colour, so a state reads at a glance and takes little room. The text is the one the project wrote; the colour is a meaning, whose shades the theme gives. A missing value draws no badge.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each colour, in a display', fn () => [
                $this->display->value('Default', 'Imported')->badge(Color::Default),
                $this->display->value('Muted', 'Draft')->badge(Color::Muted),
                $this->display->value('Primary', 'Team plan')->badge(Color::Primary),
                $this->display->value('Success', 'Open')->badge(Color::Success),
                $this->display->value('Warning', 'Due soon')->badge(Color::Warning),
                $this->display->value('Danger', 'Closed')->badge(Color::Danger),
                $this->display->value('Info', 'In review')->badge(Color::Info),
            ]),
            StoryCase::display('A missing value: no badge, its short dash', fn () => [
                $this->display->value('State', 'Open')->badge(Color::Success),
                $this->display->value('Label', null)->badge(Color::Primary),
            ]),
            StoryCase::table(
                'Each colour, in a column, by row',
                fn () => [
                    $this->column->text('title'),
                    $this->column->text('state')->badge(fn (array $row): Color => match ($row['state']) {
                        'Open' => Color::Success,
                        'Draft' => Color::Muted,
                        'Closed' => Color::Danger,
                        'Due soon' => Color::Warning,
                        'In review' => Color::Info,
                        'Pinned' => Color::Primary,
                        default => Color::Default,
                    }),
                ],
                rows: [
                    ['id' => 1, 'title' => 'Free the shuttle before each pass', 'state' => 'Open'],
                    ['id' => 2, 'title' => 'Try a wider warp', 'state' => 'Draft'],
                    ['id' => 3, 'title' => 'Name the colours of the thread', 'state' => 'Closed'],
                    ['id' => 4, 'title' => 'Oil the loom', 'state' => 'Due soon'],
                    ['id' => 5, 'title' => 'Count the passes', 'state' => 'In review'],
                    ['id' => 6, 'title' => 'Read me first', 'state' => 'Pinned'],
                    ['id' => 7, 'title' => 'Old thread', 'state' => 'Imported'],
                    ['id' => 8, 'title' => 'Nobody said', 'state' => null],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }
}
