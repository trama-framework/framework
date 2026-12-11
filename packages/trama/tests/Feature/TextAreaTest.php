<?php

declare(strict_types=1);

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\TableFilters;

/*
 * A text area: a field of many lines, in the box of a text input.
 */

it('draws a text area of three lines by default, bound to its place, with its placeholder', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->textarea('comment')->placeholder('Write <here>'), null, [], 'formData.comment')->render();

    expect($html)->toMatch('#<textarea\s+id="comment"\s+class="fi-input"\s+rows="3"\s+placeholder="Write &lt;here&gt;"\s+wire:model="formData.comment"#')
        ->toContain('trama-textarea', '</textarea>');
});

it('shows the number of lines it is given, its error, and nothing to type when disabled', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->textarea('reason')->rows(6)->required()->disabled(), null, ['Say why.'], 'formData.reason')->render();

    expect($html)->toContain('rows="6"', 'aria-invalid="true"', 'Say why.', 'disabled')->not->toContain('required');
});

it('refuses fewer than one line, naming the field', function (): void {
    expect(fn () => (new FieldFactory)->textarea('comment')->rows(0))
        ->toThrow(LogicException::class, 'The text area [comment] shows at least 1 line, and was given 0.');
});

it('is no filter of a table: a filter is a text or a select', function (): void {
    expect(fn () => app(TableFilters::class)->of(aConfiguredTable(fn (FieldFactory $field): array => [$field->textarea('notes')])))
        ->toThrow(LogicException::class, 'A filter is a text, a select or a radio');
});
