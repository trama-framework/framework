<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\IconStyle;
use Trama\Screen\Screen;
use Trama\Screen\Table\ColumnFactory;

/*
 * A badge: a short text in a small rounded label, on a background of its
 * colour, as a piece and as a column. The text is the project's; a missing
 * one draws no badge, and its short dash stays.
 */

it('draws a badge piece in its colour, each colour its class, with its label', function (Color $color, string $class): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([$display->badge('Open', $color)->label('State')])->render();

    expect($html)->toMatch('#<dt class="trama-display-label">State</dt>\s*<dd class="trama-display-text"><span class="trama-badge trama-badge-'.$class.' trama-piece-badge" title="Open">Open</span></dd>#');
})->with([
    [Color::Default, 'default'],
    [Color::Muted, 'muted'],
    [Color::Primary, 'primary'],
    [Color::Success, 'success'],
    [Color::Warning, 'warning'],
    [Color::Danger, 'danger'],
    [Color::Info, 'info'],
]);

it('draws no badge for a missing text: its short dash takes its place', function (?string $missing): void {
    $html = (new DisplayFactory)->badge($missing, Color::Primary)->draw();

    expect($html)->not->toContain('trama-badge')
        ->toContain('<span aria-hidden="true">-</span><span class="fi-sr-only">None</span>');
})->with([[null], ['']]);

it('draws the icon of a badge before its text, in the colour its style says', function (): void {
    $display = new DisplayFactory;

    expect($display->badge('Merged', Color::Info)->icon(Icon::Check)->draw())->toMatch('#^<span class="trama-badge trama-badge-info trama-piece-badge" title="Merged"><svg[^>]*class="[^"]*trama-badge-icon[^"]*"[^>]*>.*</svg>Merged</span>$#s')
        ->and($display->badge('Merged', Color::Info)->icon(Icon::Check, fn (IconStyle $icon) => $icon->color(Color::Success))->draw())->toContain('<span class="trama-display-color-success"><svg');
});

it('draws the text of each row of a badge column in the colour its function gives the row', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->badge('state', fn (array $row): Color => $row['state'] === 'Open' ? Color::Success : Color::Danger)],
        [['id' => '1', 'state' => 'Open'], ['id' => '2', 'state' => 'Closed']],
    );

    expect($html)->toContain('<span class="trama-badge trama-badge-success trama-piece-badge" title="Open">Open</span>', '<span class="trama-badge trama-badge-danger trama-piece-badge" title="Closed">Closed</span>');
});

it('takes one colour for every row of a badge column from color(), on every screen and from a screen, Default when none is said', function (): void {
    $column = new ColumnFactory;

    expect(aTableOf([$column->badge('plan')->color(Color::Primary), $column->badge('seat')], [['id' => '1', 'plan' => 'Team', 'seat' => 'Ten']]))
        ->toContain('<span class="trama-badge trama-badge-primary trama-piece-badge" title="Team">Team</span>', '<span class="trama-badge trama-badge-default trama-piece-badge" title="Ten">Ten</span>');
});

it('draws no badge for a missing value of a badge column, and a short dash with words for a screen reader, asking its function nothing', function (): void {
    $column = new ColumnFactory;
    $asked = 0;

    $html = aTableOf(
        [$column->badge('state', function (array $row) use (&$asked): Color {
            $asked++;

            return Color::Success;
        })],
        [['id' => '1', 'state' => null], ['id' => '2', 'state' => '']],
    );

    expect($html)->not->toContain('trama-badge trama-badge-')
        ->and(substr_count($html, '<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>'))->toBe(2)
        ->and($asked)->toBe(0);
});

it('refuses a function of the colour that answers something that is not a colour, naming the column', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->badge('state', fn (array $row): string => 'green')], [['id' => '1', 'state' => 'Open']]))
        ->toThrow(LogicException::class, 'The column [state] has a badge whose function answered something that is not a Color: a string.');
});

it('draws the badges of a column in the colour color() says from a screen', function (): void {
    $column = new ColumnFactory;

    expect(aTableOf([$column->badge('plan')->color(Color::Info)->color(Color::Danger, from: Screen::Medium)], [['id' => '1', 'plan' => 'Team']]))
        ->toContain('<span class="trama-badge trama-badge-info trama-medium-badge-danger trama-piece-badge" title="Team">Team</span>');
});
