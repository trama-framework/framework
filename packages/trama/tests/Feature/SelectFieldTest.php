<?php

declare(strict_types=1);

use Livewire\Livewire;
use Trama\Screen\Form\FieldBinding;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Form\FieldViewData;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SelectFieldViewData;
use Trama\Screen\Gallery\GalleryStory;

function selectField(): SelectField
{
    return (new FieldFactory)->select('status')
        ->options(['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived']);
}

function selectViewData(SelectField $field, mixed $value): SelectFieldViewData
{
    return $field->viewData(new FieldViewData(
        name: $field->name,
        label: $field->resolvedLabel(),
        value: $value,
        required: false,
        disabled: false,
        errors: [],
        binding: new FieldBinding("formData.{$field->name}"),
    ));
}

/**
 * A piece of JSON as it is written inside an HTML attribute: quotes as \u0022.
 */
function insideAttribute(string $json): string
{
    return str_replace('"', '\\u0022', $json);
}

function drawSelect(SelectField $field, mixed $value = null, array $errors = []): string
{
    return app(FieldRenderer::class)->render($field, $value, $errors, 'formData.status')->render();
}

it('gives its view the options in the order they were written', function (): void {
    $data = selectViewData(selectField(), null);

    expect(array_map(fn ($option) => [$option->value, $option->label], $data->options))
        ->toBe([['draft', 'Draft'], ['active', 'Active'], ['archived', 'Archived']])
        ->and($data->selectedLabel)->toBeNull();
});

it('tells its view the label of the chosen option', function (): void {
    expect(selectViewData(selectField(), 'active')->selectedLabel)->toBe('Active')
        ->and(selectViewData(selectField(), 'gone')->selectedLabel)->toBeNull();
});

it('treats a value as text, even when its key is a number', function (): void {
    $field = (new FieldFactory)->select('year')->options(['2025' => 'Last year', '2026' => 'This year']);
    $data = selectViewData($field, 2026);

    expect($data->options[0]->value)->toBe('2025')
        ->and($data->selectedLabel)->toBe('This year');
});

it('has a placeholder of its own, or the one of the framework', function (): void {
    expect(selectViewData(selectField(), null)->placeholder)->toBe('Select an option')
        ->and(selectViewData(selectField()->placeholder('Choose a status'), null)->placeholder)->toBe('Choose a status');
});

it('speaks the language of the application', function (): void {
    app()->setLocale('pt_BR');

    $data = selectViewData(selectField(), null);

    expect($data->placeholder)->toBe('Selecione uma opção')
        ->and($data->clearLabel)->toBe('Limpar seleção')
        ->and($data->noOptionsMessage)->toBe('Nenhuma opção disponível');
});

it('hands the control its value, its options and its texts', function (): void {
    $html = drawSelect(selectField(), 'active');

    expect($html)
        ->toContain('x-data="tramaSelect(')
        ->toContain('value: $wire.$entangle(&quot;formData.status&quot;)')
        ->toContain(insideAttribute('"value":"archived"'))
        ->toContain("selectedLabel: 'Active'")
        ->toContain('disabled: false')
        ->toContain('wire:ignore')
        ->toContain('for="status"');
});

it('tells the control when the field is disabled, required or wrong', function (): void {
    expect(drawSelect(selectField()->disabled()))->toContain('disabled: true');

    $html = drawSelect(selectField()->required(), errors: ['Choose a status.']);

    expect($html)
        ->toContain(insideAttribute('"aria-required":"true"'))
        ->toContain(insideAttribute('"aria-invalid":"true"'))
        ->toContain(insideAttribute('"aria-describedby":"status-error"'))
        ->toContain('Choose a status.');
});

it('cannot be broken out of by what a project writes in an option', function (): void {
    $field = (new FieldFactory)->select('status')->options(['x' => '"})</script><script>alert(1)</script>']);

    expect(drawSelect($field, 'x'))->not->toContain('<script>alert(1)');
});

it('keeps on the server what a person chose in the gallery', function (): void {
    Livewire::test(GalleryStory::class, ['story' => 'select'])
        ->assertSee('Choose the country of the customer.')
        ->set('formData.status', 'active')
        ->assertSet('formData.status', 'active');
});
