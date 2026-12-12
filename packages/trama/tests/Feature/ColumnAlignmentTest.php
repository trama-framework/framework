<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\VerticalAlignment;

/*
 * Where a text stands across its room, as CSS text-align: a piece that holds
 * text aligns its own lines and overrides what it inherits; a column aligns
 * its cells. The head is not a cell of the column: HTML has no column it
 * could inherit from, so it keeps its own alignment, the one its label says.
 */

it('aligns the cells of a text, a badge and a raw column, and not their heads', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('orders')->horizontalAlignment(HorizontalAlignment::Right),
        $column->badge('state')->horizontalAlignment(HorizontalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
        $column->raw('name', fn (CellFactory $cell, array $row): array => [$cell->text($row['name'])])->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Bottom),
    ], [['id' => '1', 'orders' => '12', 'state' => 'Open', 'name' => 'Ada']]);

    expect(classesOf($html, 'fi-ta-cell'))->toBe([
        'fi-ta-cell trama-align-right',
        'fi-ta-cell trama-align-center trama-large-align-left',
        'fi-ta-cell trama-vertical-align-bottom trama-align-center',
    ])
        ->and(classesOf($html, 'fi-ta-header-cell'))->toBe(['fi-ta-header-cell', 'fi-ta-header-cell', 'fi-ta-header-cell']);
});

it('aligns the head of a column by its label alone, and its cells by the column alone', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('orders')->label('Orders', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right)),
    ], [['id' => '1', 'orders' => '12']]);

    expect(classesOf($html, 'fi-ta-header-cell'))->toBe(['fi-ta-header-cell trama-align-right'])
        ->and(classesOf($html, 'fi-ta-cell'))->toBe(['fi-ta-cell']);
});

it('answers a copy: the column written before stays at the left', function (): void {
    $column = (new ColumnFactory)->text('orders');
    $column->horizontalAlignment(HorizontalAlignment::Right);

    expect(classesOf(aTableOf([$column], [['id' => '1', 'orders' => '12']]), 'fi-ta-cell'))->toBe(['fi-ta-cell']);
});

it('draws a column with its cells at the right and its head at the left', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([$column->text('orders')->horizontalAlignment(HorizontalAlignment::Right)->label('Orders', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Left))], [['id' => '1', 'orders' => '12']]);

    expect(classesOf($html, 'fi-ta-cell'))->toBe(['fi-ta-cell trama-align-right'])
        ->and(classesOf($html, 'fi-ta-header-cell'))->toBe(['fi-ta-header-cell trama-align-left']);
});

it('aligns the lines of a text, code and a map on their own, overriding the alignment of the container that holds them', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->stack([
            $display->text('A long text')->horizontalAlignment(HorizontalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Large),
            $display->text('12')->horizontalAlignment(HorizontalAlignment::Left)->label('Open'),
            $display->code('make check')->horizontalAlignment(HorizontalAlignment::Right),
            $display->keyValues(['plan' => 'team'])->horizontalAlignment(HorizontalAlignment::Center),
            $display->text('Inherits'),
        ])->horizontalAlignment(HorizontalAlignment::Right),
    ])->render();

    expect($html)->toContain('<div class="trama-container trama-stack trama-align-right">')
        ->toContain('<span class="trama-text-aligned trama-align-center trama-large-align-right">A long text</span>')
        ->toMatch('#<dt class="trama-display-label">Open</dt>\s*<dd class="trama-display-text trama-text-aligned trama-align-left">12</dd>#')
        ->toContain('<span class="trama-piece-code trama-display-size-medium trama-text-aligned trama-align-right"><pre')
        ->toContain('<div class="trama-text-aligned trama-align-center"><dl class="trama-key-values">')
        // A text that says nothing inherits the one of its container.
        ->toContain('<div class="trama-display-piece">Inherits</div>');
});
