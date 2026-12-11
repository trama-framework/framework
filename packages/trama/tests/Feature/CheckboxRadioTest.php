<?php

declare(strict_types=1);

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;

/*
 * A checkbox, a yes or no, and a radio, one choice of a short list in sight.
 */

it('draws a checkbox with its label beside it, bound to its place, and its error', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->checkbox('terms')->label('I accept <the> terms')->required(), null, ['Accept them.'], 'formData.terms')->render();

    expect($html)->toMatch('#<input\s+type="checkbox"\s+id="terms"\s+class="fi-checkbox-input fi-invalid"#')
        ->toContain('wire:model="formData.terms"', 'I accept &lt;the&gt; terms', 'fi-fo-field-label-required-mark', 'id="terms-error"', 'Accept them.');
});

it('draws a radio as a group with its label as legend and a round button for each option, in order', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->radio('plan')->options(['free' => 'Free', 'team' => 'Team <plus>']), null, [], 'formData.plan')->render();

    preg_match_all('#<input\s+type="radio"\s+id="plan-(\d)"\s+name="plan"\s+value="([^"]+)"#', $html, $found);

    expect($found[2])->toBe(['free', 'team'])
        ->and($html)->toContain('<legend class="fi-fo-field-label">', 'Team &lt;plus&gt;', 'wire:model="formData.plan"');
});

it('refuses a radio with no option, naming it', function (): void {
    expect(fn () => app(FieldRenderer::class)->render((new FieldFactory)->radio('plan'), null, [], 'formData.plan'))
        ->toThrow(LogicException::class, "The radio [plan] has no option. Write them with options(['value' => 'Label', ...]).");
});

it('draws a radio as toggle buttons when it says so, the same round buttons inside, and as a list otherwise', function (): void {
    $renderer = app(FieldRenderer::class);

    expect($renderer->render((new FieldFactory)->radio('period')->options(['day' => 'Day', 'week' => 'Week'])->buttons(), null, [], 'formData.period')->render())->toContain('<div class="trama-choices trama-choice-buttons">', 'type="radio"')
        ->and($renderer->render((new FieldFactory)->radio('period')->options(['day' => 'Day']), null, [], 'formData.period')->render())->toContain('<div class="trama-choices">');
});
