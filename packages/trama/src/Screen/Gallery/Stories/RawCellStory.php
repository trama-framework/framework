<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Illuminate\Support\Str;
use Trama\Screen\Color;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Grammar;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class RawCellStory extends Story
{
    public function __construct(private ColumnFactory $column) {}

    public function title(): string
    {
        return 'Raw cell';
    }

    public function description(): string
    {
        return 'A column whose cell is built from Trama pieces: a text, a badge, an icon, code, a new line, a line across. The pieces flow one after the other, in the order written, and each one escapes what it shows: a cell holds no text and no HTML of its own. A cell with no piece draws a short dash.';
    }

    public function cases(): array
    {
        return [
            StoryCase::table(
                'A message cut, and its repository as a badge on the line under it, between quotes',
                fn () => [
                    $this->column->raw('message', self::commit(...))->wrap(),
                    $this->column->text('committedAt')->label('When'),
                ],
                rows: [
                    ['id' => 1, 'message' => 'Tighten the warp before weaving, so the thread no longer slips on long runs', 'repository' => 'acme/loom', 'committedAt' => '2026-12-04'],
                    ['id' => 2, 'message' => 'Write down the sizes of the looms', 'repository' => 'acme/notes', 'committedAt' => '2026-12-03'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'An icon, a text and code, side by side',
                fn () => [
                    $this->column->text('name'),
                    $this->column->raw('check', self::check(...)),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Format', 'passed' => true, 'command' => 'make format'],
                    ['id' => 2, 'name' => 'Check', 'passed' => false, 'command' => 'make check'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'A line across the cell, between a name and its notes',
                fn () => [
                    $this->column->raw('name', self::nameAndNote(...))->wrap(),
                    $this->column->text('city'),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'note' => 'Wants the loom delivered before the end of the month', 'city' => 'London'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'note' => 'Asked for a second shuttle', 'city' => 'New York'],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::table(
                'A cell with no piece: a short dash',
                fn () => [
                    $this->column->text('name'),
                    $this->column->raw('labels', self::labels(...)),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Free the shuttle', 'labels' => [['name' => 'bug'], ['name' => 'loom']]],
                    ['id' => 2, 'name' => 'Try a wider warp', 'labels' => []],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            StoryCase::tableSkeleton(
                'While it loads',
                fn () => [
                    $this->column->raw('message', self::commit(...))->wrap(),
                    $this->column->text('committedAt')->label('When'),
                ],
                pageSize: 3,
            ),
        ];
    }

    /**
     * The message cut, and its repository as a badge on the line under it, between quotes.
     *
     * @param  array{message: string, repository: string}  $commit
     * @return list<Piece>
     */
    private static function commit(CellFactory $cell, array $commit): array
    {
        return [
            $cell->text("'"),
            $cell->text(Str::limit($commit['message'], 45)),
            $cell->newLine(),
            $cell->badge($commit['repository'], Color::Primary),
            $cell->text("'"),
        ];
    }

    /**
     * @param  array{passed: bool, command: string}  $row
     * @return list<Piece>
     */
    private static function check(CellFactory $cell, array $row): array
    {
        return [
            $cell->icon($row['passed'] ? Icon::CheckCircle : Icon::XCircle)->color($row['passed'] ? Color::Success : Color::Danger)->label($row['passed'] ? 'Passed' : 'Failed'),
            $cell->text(' '),
            $cell->text($row['passed'] ? 'Passed' : 'Failed')->weight(Weight::Medium),
            $cell->text(' on '),
            $cell->code('Command', $row['command'])->grammar(Grammar::Shell)->hideLabel(),
        ];
    }

    /**
     * @param  array{name: string, note: string}  $row
     * @return list<Piece>
     */
    private static function nameAndNote(CellFactory $cell, array $row): array
    {
        return [
            $cell->avatar(null, $row['name']),
            $cell->text(' '),
            $cell->text($row['name'])->weight(Weight::Bold),
            $cell->separator()->spacing(Size::Small),
            $cell->text($row['note'])->color(Color::Muted),
        ];
    }

    /**
     * Each label a badge, a space after it; none draws the short dash.
     *
     * @param  array{labels: list<array{name: string}>}  $row
     * @return list<Piece>
     */
    private static function labels(CellFactory $cell, array $row): array
    {
        $pieces = [];

        foreach ($row['labels'] as $label) {
            $pieces[] = $cell->badge($label['name'], Color::Info);
            $pieces[] = $cell->text(' ');
        }

        return $pieces;
    }
}
