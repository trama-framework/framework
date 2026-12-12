<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Table\CellFactory;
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
        return 'An icon, for a yes or no or a state, in a colour. It is decoration unless it has a label: a hidden one is what a screen reader reads in its place. In a raw column, each row answers its piece: an icon, or its text.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display: an icon with its label, in a colour; a text where there is no icon, and a missing text its dash', fn () => [
                $this->display->icon(Icon::CheckCircle)->color(Color::Success)->label('Verified'),
                $this->display->icon(Icon::XCircle)->color(Color::Danger)->label('Blocked'),
                $this->display->text('Not asked')->label('Two steps'),
                $this->display->text(null)->label('Plan'),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar stands for the icon', fn (?GalleryCity $city) => [
                $this->display->icon(Icon::CheckCircle)->color(Color::Success)->label('Verified'),
            ]),
            StoryCase::table(
                'In a raw column: the icon and the colour of each row, its text where it has none, and the text for a screen reader in a hidden label',
                fn () => [
                    $this->column->text('name'),
                    $this->column->raw('state', self::state(...)),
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

    /**
     * The icon of a state, with a hidden label a screen reader reads, or its text where it has none.
     *
     * @param  array{state: string}  $row
     * @return list<Piece>
     */
    private static function state(CellFactory $cell, array $row): array
    {
        return [match ($row['state']) {
            'paid' => $cell->icon(Icon::CheckCircle)->color(Color::Success)->label('Paid', fn (LabelStyle $label) => $label->hide()),
            'overdue' => $cell->icon(Icon::ExclamationTriangle)->color(Color::Danger)->label('Overdue', fn (LabelStyle $label) => $label->hide()),
            default => $cell->text($row['state'])->color(Color::Muted),
        }];
    }
}
