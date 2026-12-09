<?php

declare(strict_types=1);

use Trama\Data\SortDirection;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\TableFilters;
use Trama\Screen\Table\TableRenderer;

/*
 * What a field says of itself and what stands in its box: a hint in the
 * tooltip of an (i), what Trama says of a select in the same tooltip, a
 * prefix and a suffix, the label inside the box of a filter. And a column
 * that wraps, and a value of a display that takes the room of two.
 */

it('draws an (i) by the label of a field with a hint, its text in the tooltip and for a screen reader', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->text('slug')->label('Slug')->hint('It goes in the address.'), '', [], 'formData.slug')->render();

    expect($html)->toContain('data-trama-tooltip="It goes in the address."', 'aria-describedby="slug-hint"', '<span id="slug-hint" class="fi-sr-only">It goes in the address.</span>', 'About Slug');
});

it('draws no (i) for a field with nothing to say', function (): void {
    expect(app(FieldRenderer::class)->render((new FieldFactory)->text('slug'), '', [], 'formData.slug')->render())->not->toContain('trama-hint');
});

it('puts what Trama says of a select under the hint of the project, in one tooltip, and no line under the field', function (): void {
    $field = new FieldFactory;
    $select = $field->select('city')->options(['a' => 'A'])->hint('Where Acme has a loom.');
    $select->optionsRead(['a' => 'A'], 'Shows the first 1.');

    $row = app(TableFilters::class)->viewData([$select], ['city' => ''], '', 'applyFilters', [], new ServerCall('clearFilters'));
    $html = implode('', array_map(static fn ($drawn): string => $drawn->toHtml(), $row->fields ?? []));

    expect($html)->toContain('data-trama-tooltip="Where Acme has a loom.'."\n".'Shows the first 1."')
        ->not->toContain('trama-select-note');
});

it('draws a prefix and a suffix inside the box of a text and of a select, a text or an icon', function (): void {
    $field = new FieldFactory;

    $text = app(FieldRenderer::class)->render($field->text('price')->prefix('R$')->suffix('/mês'), '', [], 'formData.price')->render();
    $select = app(FieldRenderer::class)->render($field->select('folder')->options(['a' => 'A'])->prefixIcon(Icon::Folder), 'a', [], 'formData.folder')->render();

    expect($text)->toMatch('#<div[^>]*class="fi-input-wrp-prefix[^"]*"[^>]*>.*?R\$#s')
        ->toMatch('#class="fi-input-wrp-suffix[^"]*".*?/mês#s')
        ->and($select)->toMatch('#fi-input-wrp-prefix.*?<span class="trama-affix-icon" aria-hidden="true"><svg#s');
});

it('puts the label of each filter inside its box when the table says so: a screen reader still hears it, the empty value is the label', function (): void {
    $field = new FieldFactory;

    $row = app(TableFilters::class)->viewData(
        [$field->select('state')->options(['open' => 'Open']), $field->text('name')->hint('A part of the name.')],
        ['state' => '', 'name' => ''],
        '',
        'applyFilters',
        [],
        new ServerCall('clearFilters'),
        labelsInside: true,
    );
    $html = implode('', array_map(static fn ($drawn): string => $drawn->toHtml(), $row->fields ?? []));

    expect($html)->toContain('class="fi-fo-field-label-col fi-sr-only"', '<label for="filter-state"', "selectedLabel: 'State'", 'placeholder="Name"', 'trama-hint trama-hint-inside')
        ->not->toContain("selectedLabel: 'Any'");
});

it('lets the text of a column that wraps break in lines, and no other', function (): void {
    $column = new ColumnFactory;

    $html = app(TableRenderer::class)->render(
        columns: [$column->text('title')->wrap(), $column->text('state')],
        rows: [['id' => '1', 'title' => 'A long title', 'state' => 'Open']],
        sortedBy: null,
        sortDirection: SortDirection::Ascending,
        sortMethod: null,
        emptyState: new EmptyStateViewData('Nothing', null),
    )->render();

    expect($html)->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-wrap">A long title</div>', '<div class="fi-ta-text fi-ta-text-item fi-size-sm">Open</div>');
});

it('gives a wide value of a display the room of two values', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([$display->value('Name', 'Ada Lovelace')->wide(), $display->value('Login', 'ada')])->render();

    expect(substr_count($html, 'class="trama-display-value trama-display-value-wide"'))->toBe(1)
        ->and(substr_count($html, 'class="trama-display-value"'))->toBe(1);
});
