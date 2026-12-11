<?php

declare(strict_types=1);

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Form\TextType;

/*
 * The kind of text a text field takes, said to the browser.
 */

it('says to the browser the kind of text the field takes, and plain text by default', function (?TextType $type, string $written): void {
    $field = (new FieldFactory)->text('value');

    $html = app(FieldRenderer::class)->render($type === null ? $field : $field->type($type), null, [], 'formData.value')->render();

    expect($html)->toMatch('#<input\s+type="'.$written.'"#');
})->with([
    'by default' => [null, 'text'],
    'an email' => [TextType::Email, 'email'],
    'a password' => [TextType::Password, 'password'],
    'a number' => [TextType::Number, 'number'],
    'a telephone' => [TextType::Telephone, 'tel'],
    'an address' => [TextType::Url, 'url'],
]);

it('lets the browser fill a password it keeps, and nothing else', function (): void {
    $renderer = app(FieldRenderer::class);

    expect($renderer->render((new FieldFactory)->text('password')->type(TextType::Password), null, [], 'formData.password')->render())->toContain('autocomplete="current-password"')
        ->and($renderer->render((new FieldFactory)->text('email')->type(TextType::Email), null, [], 'formData.email')->render())->not->toContain('autocomplete');
});
