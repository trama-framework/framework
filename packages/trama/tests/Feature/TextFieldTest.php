<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Gallery\FieldGallery;
use Trama\Tests\Fixtures\PlainPanel;

function drawTextField(callable $configure, mixed $value = null, array $errors = []): string
{
    $field = (new FieldFactory)->text('company');
    $configure($field);

    return app(FieldRenderer::class)->render($field, $value, $errors, 'formData.company')->render();
}

it('draws a label, a control bound to the server and nothing else', function (): void {
    $html = drawTextField(fn ($field) => $field);

    expect($html)
        ->toContain('for="company"')
        ->toContain('id="company"')
        ->toContain('wire:model="formData.company"')
        ->toContain('Company')
        ->not->toContain('required')
        ->not->toContain('disabled')
        ->not->toContain('placeholder')
        ->not->toContain('data-validation-error');
});

it('marks a required field in the label and in the control', function (): void {
    $html = drawTextField(fn ($field) => $field->required()->placeholder('Acme Ltd'));

    expect($html)
        ->toContain('fi-fo-field-label-required-mark')
        ->toContain('placeholder="Acme Ltd"')
        ->toMatch('/<input[^>]*\srequired/');
});

it('does not ask for a value of a disabled field', function (): void {
    $html = drawTextField(fn ($field) => $field->required()->disabled());

    expect($html)
        ->toMatch('/<input[^>]*\sdisabled/')
        ->not->toMatch('/<input[^>]*\srequired/')
        ->not->toContain('fi-fo-field-label-required-mark');
});

it('shows the errors of the field and tells assistive technology', function (): void {
    $one = drawTextField(fn ($field) => $field, errors: ['Already in use.']);

    expect($one)
        ->toContain('<p id="company-error"')
        ->toContain('Already in use.')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="company-error"');

    expect(drawTextField(fn ($field) => $field, errors: ['Too short.', 'Not a name.']))
        ->toContain('<ul id="company-error"')
        ->toContain('Too short.')
        ->toContain('Not a name.');
});

it('escapes what a project and a person write', function (): void {
    $html = drawTextField(
        fn ($field) => $field->label('<b>Company</b>')->placeholder('"><script>'),
        errors: ['<i>bad</i>'],
    );

    expect($html)->not->toContain('<b>Company</b>')->not->toContain('<script>')->not->toContain('<i>bad</i>');
});

it('keeps on the server what a person typed in the gallery', function (): void {
    Livewire::test(FieldGallery::class)
        ->assertSee('Company name')
        ->assertSee('This tax number is already in use.')
        ->set('formData.name', 'Ada Lovelace')
        ->assertSet('formData.name', 'Ada Lovelace')
        ->assertSee('Ada Lovelace');
});

it('offers the gallery only while the application is in debug mode', function (bool $debug, int $status): void {
    config(['app.debug' => $debug]);
    Route::middleware('web')->group(PlainPanel::routes());

    $this->get('/admin/_trama/gallery')->assertStatus($status);
})->with([
    'in debug mode' => [true, 200],
    'in production' => [false, 404],
]);
