<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Table\ColumnFactory;

/*
 * A badge: a short text in a small rounded label, on a background of its
 * colour, on a value of a display and in a text column. The text is the
 * project's; a missing value draws no badge, and its short dash stays.
 */

it('draws a value of a display in a badge of its colour, each colour its class', function (Color $color, string $class): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([$display->value('State', 'Open')->badge($color)])->render();

    expect($html)->toMatch('#<dd class="[^"]*">(?:<!--[^>]*-->)?<span class="trama-badge trama-badge-'.$class.'">Open</span>#');
})->with([
    [Color::Default, 'default'],
    [Color::Muted, 'muted'],
    [Color::Primary, 'primary'],
    [Color::Success, 'success'],
    [Color::Warning, 'warning'],
    [Color::Danger, 'danger'],
    [Color::Info, 'info'],
]);

it('draws no badge for a missing value of a display: its short dash takes its place', function (?string $missing): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([$display->value('Label', $missing)->badge(Color::Primary)])->render();

    expect($html)->not->toContain('trama-badge')
        ->toContain('<span aria-hidden="true">-</span><span class="fi-sr-only">None</span>');
})->with([[null], ['']]);

it('draws the text of each row of a column in a badge of the colour its function gives the row', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('state')->badge(fn (array $row): Color => $row['state'] === 'Open' ? Color::Success : Color::Danger)],
        [['id' => '1', 'state' => 'Open'], ['id' => '2', 'state' => 'Closed']],
    );

    expect($html)->toContain('<span class="trama-badge trama-badge-success">Open</span>', '<span class="trama-badge trama-badge-danger">Closed</span>');
});

it('takes one colour for every row of a column', function (): void {
    $column = new ColumnFactory;

    expect(aTableOf([$column->text('plan')->badge(Color::Primary)], [['id' => '1', 'plan' => 'Team'], ['id' => '2', 'plan' => 'Solo']]))
        ->toContain('<span class="trama-badge trama-badge-primary">Team</span>', '<span class="trama-badge trama-badge-primary">Solo</span>');
});

it('draws no badge for a missing value of a column, and a short dash with words for a screen reader, asking its function nothing', function (): void {
    $column = new ColumnFactory;
    $asked = 0;

    $html = aTableOf(
        [$column->text('state')->badge(function (array $row) use (&$asked): Color {
            $asked++;

            return Color::Success;
        })],
        [['id' => '1', 'state' => null], ['id' => '2', 'state' => '']],
    );

    expect($html)->not->toContain('trama-badge trama-badge-')
        ->and(substr_count($html, '<span class="trama-badge-missing" aria-hidden="true">-</span><span class="fi-sr-only">None</span>'))->toBe(2)
        ->and($asked)->toBe(0);
});

it('refuses a function of the colour that answers something that is not a colour, naming the column', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->text('state')->badge(fn (array $row): string => 'green')], [['id' => '1', 'state' => 'Open']]))
        ->toThrow(LogicException::class, 'The column [state] has a badge whose function answered something that is not a Color: a string.');
});

it('draws a badge and an avatar together, the avatar first', function (): void {
    $column = new ColumnFactory;

    expect(aTableOf([$column->text('owner')->avatar('picture')->badge(Color::Info)], [['id' => '1', 'owner' => 'acme', 'picture' => null]]))
        ->toContain('<span class="trama-avatar-initials">A</span></span><span class="trama-with-avatar-text"><span class="trama-badge trama-badge-info">acme</span></span>');
});
