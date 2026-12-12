<?php

declare(strict_types=1);

use Trama\Screen\Form\FieldBinding;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldViewData;
use Trama\Screen\Form\TextFieldViewData;

it('makes a label from the name of the field', function (string $name, string $label): void {
    expect((new FieldFactory)->text($name)->resolvedLabel())->toBe($label);
})->with([
    ['name', 'Name'],
    ['taxId', 'Tax id'],
    ['billingAddress.zipCode', 'Zip code'],
    ['first_name', 'First name'],
]);

it('uses the label it was given', function (): void {
    expect((new FieldFactory)->text('company')->label('Company name')->resolvedLabel())->toBe('Company name');
});

it('is neither required nor disabled until it is told so', function (): void {
    $field = (new FieldFactory)->text('name');

    expect($field->isRequired())->toBeFalse()->and($field->isDisabled())->toBeFalse();

    $told = $field->required()->disabled();

    // Each option answers a copy: the field written before it stays as it was.
    expect($told->isRequired())->toBeTrue()->and($told->isDisabled())->toBeTrue()
        ->and($field->isRequired())->toBeFalse()->and($field->isDisabled())->toBeFalse();
});

it('gives its view the common part of a field and what a text field adds', function (): void {
    $common = new FieldViewData(
        name: 'company',
        label: 'Company name',
        value: 'Acme',
        required: true,
        disabled: false,
        errors: [],
        binding: new FieldBinding('formData.company'),
    );

    $field = (new FieldFactory)->text('company')->placeholder('Acme Ltd');
    $data = $field->viewData($common);

    expect($data)->toBeInstanceOf(TextFieldViewData::class)
        ->and($data->field)->toBe($common)
        ->and($data->placeholder)->toBe('Acme Ltd')
        ->and($field->view())->toBe('trama::fields.text');
});

it('writes what connects a control to the value on the server', function (): void {
    $binding = new FieldBinding('formData.billingAddress.zipCode');

    expect((string) $binding->writeInputAttribute())->toBe('wire:model="formData.billingAddress.zipCode"')
        ->and((string) $binding->writeAlpineVariable())->toBe('$wire.$entangle(&quot;formData.billingAddress.zipCode&quot;)');
});

it('uses another view at one place of use, and the view of the class everywhere else', function (): void {
    $replaced = (new FieldFactory)->text('name')->useView('fields.big-text');
    $untouched = (new FieldFactory)->text('name');

    expect($replaced->resolvedView())->toBe('fields.big-text')
        ->and($replaced->view())->toBe('trama::fields.text')
        ->and($untouched->resolvedView())->toBe('trama::fields.text');
});
