<?php

declare(strict_types=1);

use Trama\Screen\Form\AffixPosition;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Part\AffixStyle;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\TableFilters;

/*
 * A radio, or a radio drawn as buttons, as a filter of a table: a select in
 * all it takes, drawn with its options in sight.
 */

/** A radio of the state, as buttons, that comes with "open" chosen. */
function aStateRadio(FieldFactory $field): array
{
    return [
        $field->radio('state')->options(['open' => 'Open', 'merged' => 'Merged', 'closed' => 'Closed'])->selected('open')->buttons(),
        $field->text('text'),
    ];
}

it('takes a radio as a filter, with the option it comes with, as a select', function (): void {
    $filters = app(TableFilters::class)->of(aConfiguredTable(aStateRadio(...)));

    expect(array_map(static fn ($filter): string => $filter->name, $filters))->toBe(['state', 'text'])
        // With nothing in the address, the radio comes with its option, as a select does.
        ->and(app(TableFilters::class)->fromTheAddress($filters, []))->toBe(['state' => 'open', 'text' => '']);
});

it('keeps of what the person sends for a radio only one of its options, as for a select', function (): void {
    $tableFilters = app(TableFilters::class);
    $filters = $tableFilters->of(aConfiguredTable(aStateRadio(...)));

    expect($tableFilters->fromThePerson($filters, ['state' => 'merged', 'text' => 'loom']))->toMatchArray(['state' => 'merged', 'text' => 'loom'])
        ->and($tableFilters->fromThePerson($filters, ['state' => 'deleted', 'text' => '']))->not->toMatchArray(['state' => 'deleted']);
});

it('draws a radio filter with its options as they are, with no "Any", bound to the page, and applies it as it changes, as a select', function (): void {
    $tableFilters = app(TableFilters::class);
    $filters = $tableFilters->of(aConfiguredTable(aStateRadio(...)));

    $data = $tableFilters->viewData($filters, ['state' => 'open', 'text' => ''], '', 'applyFilters', [], new ServerCall('clearFilters'), applyOnChange: true);
    $html = (string) $data?->fields[0];

    preg_match_all('#type="radio"[^>]*value="([^"]*)"#', $html, $values);

    expect($values[1])->toBe(['open', 'merged', 'closed'])
        ->and($html)->toContain('trama-choice-buttons', 'x-model="values[&quot;state&quot;]"')
        ->and($data?->selects)->toBe(['state']);
});

it('refuses a radio filter that comes with an option it does not have, naming the table and the filter', function (): void {
    $table = aConfiguredTable(fn (FieldFactory $field): array => [$field->radio('state')->options(['open' => 'Open'])->selected('deleted')]);

    expect(fn () => app(TableFilters::class)->of($table))
        ->toThrow(LogicException::class, 'The table ['.$table::class.'] says [deleted] comes selected in the filter [state], and that is not one of its options.');
});

it('refuses a prefix on a radio, which it does not draw', function (): void {
    expect(fn () => app(FieldRenderer::class)->render((new FieldFactory)->radio('state')->options(['open' => 'Open'])->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('x')), null, [], 'formData.state'))
        ->toThrow(LogicException::class, 'which a radio does not draw');
});

it('refuses a prefix on a radio filter, as a form refuses it, with the same message', function (): void {
    $radio = (new FieldFactory)->radio('state')->options(['open' => 'Open'])->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('x'));

    expect(fn () => app(TableFilters::class)->viewData([$radio], ['state' => ''], '', 'applyFilters', [], new ServerCall('clearFilters')))
        ->toThrow(LogicException::class, 'The field [state], at [state], has affix(), which a radio does not draw.');
});
