<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;

/*
 * An icon in the place of a value of a display and of the text of a cell, for
 * a yes or no or a state, in the colour of the value. The text stays, for a
 * screen reader.
 */

it('draws an icon in the place of the text of a value, at its size and in its colour, with the text for a screen reader', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->value('Verified', 'Yes')->icon(Icon::CheckCircle)->color(Color::Success)->size(Size::Large),
    ])->render();

    expect($html)->toMatch('#<dd class="trama-display-text trama-display-size-large trama-display-weight-normal trama-display-color-success"><svg class="fi-icon fi-size-lg trama-value-icon" aria-hidden="true"[^>]*>.*</svg><span class="fi-sr-only">Yes</span></dd>#s');
});

it('draws the text of a value whose icon is null, and the short dash of a missing one, never an icon', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->value('Verified', 'Not asked')->icon(null),
        $display->value('Blocked', null)->icon(Icon::NoSymbol),
    ])->render();

    expect($html)->not->toContain('trama-value-icon')
        ->toContain('>Not asked</dd>', '<span class="fi-sr-only">'.e(__('trama::display.missing_label')).'</span>');
});

it('draws no icon in a skeleton: the grey bar stands for it', function (): void {
    $display = new DisplayFactory;

    expect(app(DisplayRenderer::class)->skeleton([$display->value('Verified', null)->icon(Icon::CheckCircle)], 'Loading')->render())
        ->not->toContain('trama-value-icon')->toContain('trama-skeleton-bar');
});

it('draws in a column the icon its function answers for each row, in the colour its function answers, and the text where it answers null', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('state')
            ->icon(fn (array $row): ?Icon => match ($row['state']) {
                'open' => Icon::CheckCircle,
                'closed' => Icon::XCircle,
                default => null,
            })
            ->color(fn (array $row): Color => $row['state'] === 'open' ? Color::Success : Color::Muted),
    ], [
        ['id' => '1', 'state' => 'open'],
        ['id' => '2', 'state' => 'closed'],
        ['id' => '3', 'state' => 'draft'],
    ]);

    expect($html)->toMatch('#<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-display-color-success"><svg class="fi-icon fi-size-md trama-value-icon"[^>]*>.*?</svg><span class="fi-sr-only">open</span></div>#s')
        ->toMatch('#<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-display-color-muted"><svg class="fi-icon fi-size-md trama-value-icon"[^>]*>.*?</svg><span class="fi-sr-only">closed</span></div>#s')
        ->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-display-color-muted">draft</div>');
});

it('refuses an icon with an avatar, and a function that answers something that is not an icon or a colour, naming the column or the value', function (Closure $draw, string $message): void {
    expect($draw)->toThrow(LogicException::class, $message);
})->with([
    'an icon and an avatar in a value' => [
        fn () => app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Owner', 'Ada')->avatar(null)->icon(Icon::User)])->render(),
        'The value [Owner] of a display has both an icon and an avatar. An icon takes the place of the text, and an avatar stands before it: write one of them.',
    ],
    'an icon and an avatar in a column' => [
        fn () => aTableOf([(new ColumnFactory)->text('owner')->avatar('picture')->icon(Icon::User)], [['id' => '1', 'owner' => 'Ada', 'picture' => null]]),
        'The column [owner] has both an icon and an avatar. An icon takes the place of the text, and an avatar stands before it: write one of them.',
    ],
    'an icon that is not one' => [
        fn () => aTableOf([(new ColumnFactory)->text('state')->icon(fn (array $row): string => 'check')], [['id' => '1', 'state' => 'open']]),
        'The column [state] has an icon whose function answered something that is not an icon: a string.',
    ],
    'a colour that is not one' => [
        fn () => aTableOf([(new ColumnFactory)->text('state')->color(fn (array $row): string => 'green')], [['id' => '1', 'state' => 'open']]),
        'The column [state] has a colour whose function answered something that is not a Color: a string.',
    ],
]);
