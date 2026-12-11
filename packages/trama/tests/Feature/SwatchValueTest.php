<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;

/*
 * A swatch: a small square of the colour the data gives before the text of a
 * value of a display and of a cell, such as the colour of a label.
 */

it('draws a swatch of the colour before the text of a value, written as an API writes it, with or without #', function (string $written, string $drawn): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Label', 'bug')->swatch($written)])->render();

    expect($html)->toContain('<span class="trama-with-swatch"><span class="trama-swatch" style="background-color: '.$drawn.'" aria-hidden="true"></span>bug</span>');
})->with([
    'six digits, no #' => ['d73a4a', '#d73a4a'],
    'six digits, capitals' => ['#0E8A16', '#0e8a16'],
    'three digits' => ['#fff', '#fff'],
]);

it('draws no swatch for a colour that is null or not written in hexadecimal, and keeps the text', function (?string $written): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Label', 'bug')->swatch($written)])->render();

    expect($html)->not->toContain('trama-swatch')->toContain('>bug</dd>');
})->with([
    'null' => [null],
    'a name' => ['red'],
    'something that would end the style' => ['fff; background: url(x)'],
]);

it('keeps the swatch with a badge, and draws the short dash of a missing value with no swatch', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->value('Label', 'bug')->swatch('d73a4a')->badge(Color::Danger),
        $display->value('Other', null)->swatch('d73a4a'),
    ])->render();

    expect($html)->toContain('<span class="trama-swatch" style="background-color: #d73a4a" aria-hidden="true"></span><span class="trama-badge trama-badge-danger">bug</span>')
        ->and(substr_count($html, 'trama-swatch"'))->toBe(1);
});

it('draws in a column the swatch its function answers for each row, and none where it answers null', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('name')->swatch(fn (array $row): ?string => $row['color'])],
        [['id' => '1', 'name' => 'bug', 'color' => 'd73a4a'], ['id' => '2', 'name' => 'question', 'color' => null]],
    );

    expect($html)->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm"><span class="trama-with-swatch"><span class="trama-swatch" style="background-color: #d73a4a" aria-hidden="true"></span>bug</span></div>')
        ->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">question</div>');
});

it('refuses a swatch with an avatar or an icon, and a function that answers something that is not a text, naming the column or the value', function (Closure $draw, string $message): void {
    expect($draw)->toThrow(LogicException::class, $message);
})->with([
    'a swatch and an avatar in a value' => [
        fn () => app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Owner', 'Ada')->avatar(null)->swatch('fff')])->render(),
        'The value [Owner] of a display has both a swatch and an avatar. Each stands before the text: write one of them.',
    ],
    'a swatch and an icon in a value' => [
        fn () => app(DisplayRenderer::class)->render([(new DisplayFactory)->value('State', 'Open')->icon(Icon::CheckCircle)->swatch('fff')])->render(),
        'The value [State] of a display has both an icon and a swatch. An icon takes the place of the text, and a swatch stands before it: write one of them.',
    ],
    'a swatch and an avatar in a column' => [
        fn () => aTableOf([(new ColumnFactory)->text('owner')->avatar('picture')->swatch(fn (array $row): string => 'fff')], [['id' => '1', 'owner' => 'Ada', 'picture' => null]]),
        'The column [owner] has both a swatch and an avatar. Each stands before the text: write one of them.',
    ],
    'a colour that is not a text' => [
        fn () => aTableOf([(new ColumnFactory)->text('name')->swatch(fn (array $row): int => 255)], [['id' => '1', 'name' => 'bug']]),
        'The column [name] has a swatch whose function answered something that is not a text or null: a int.',
    ],
]);
