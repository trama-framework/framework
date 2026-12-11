<?php

declare(strict_types=1);

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;

/*
 * A colour field and a slider: the controls of the browser, bound to the
 * value of the field.
 */

it('draws a colour field as the picker of the browser and the colour written beside it, both bound to the value', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->color('brand'), '#d73a4a', [], 'formData.brand')->render();

    expect($html)->toContain('<input type="color" class="trama-color-picker" aria-hidden="true" tabindex="-1" wire:model="formData.brand"')
        ->toMatch('#<input\s+type="text"\s+id="brand"\s+class="fi-input"#')
        ->and(substr_count($html, 'wire:model="formData.brand"'))->toBe(2);
});

it('draws a slider between its least and its most, in its steps, with the number beside it', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->slider('discount')->range(0, 50)->step(5), 25, [], 'formData.discount')->render();

    expect($html)->toMatch('#<input\s+type="range"\s+id="discount"\s+min="0"\s+max="50"\s+step="5"#')
        ->toContain('wire:model="formData.discount"', '<output for="discount" class="trama-slider-value"', '>25</output>');
});

it('refuses a slider whose most is not past its least, or whose step is none, naming it', function (Closure $build, string $message): void {
    expect($build)->toThrow(LogicException::class, $message);
})->with([
    'a most below the least' => [fn () => (new FieldFactory)->slider('level')->range(5, 1), 'The slider [level] reaches from a least to a larger most, and was given 5 to 1.'],
    'a step of nothing' => [fn () => (new FieldFactory)->slider('level')->step(0), 'The slider [level] moves in steps larger than 0, and was given 0.'],
]);

it('requires a slider that is required, and not one that is disabled', function (): void {
    $renderer = app(FieldRenderer::class);

    expect($renderer->render((new FieldFactory)->slider('level')->required(), 3, [], 'formData.level')->render())->toMatch('#type="range"[^>]*required#s')
        ->and($renderer->render((new FieldFactory)->slider('level')->required()->disabled(), 3, [], 'formData.level')->render())->not->toMatch('#\srequired\s#');
});

it('draws the hint of a slider and of a colour by their label', function (): void {
    $renderer = app(FieldRenderer::class);

    expect($renderer->render((new FieldFactory)->slider('level')->hint('From one to five.'), 3, [], 'formData.level')->render())->toContain('data-trama-tooltip="From one to five."')
        ->and($renderer->render((new FieldFactory)->color('brand')->hint('The colour of the label.'), null, [], 'formData.brand')->render())->toContain('data-trama-tooltip="The colour of the label."');
});
