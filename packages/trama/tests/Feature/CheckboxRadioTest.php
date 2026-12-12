<?php

declare(strict_types=1);

use Trama\Screen\Form\AffixPosition;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\AffixStyle;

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
        ->and($html)->toContain('<legend class="fi-fo-field-label trama-choice-line">', 'Team &lt;plus&gt;', 'wire:model="formData.plan"');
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

it('draws the hint of a checkbox and of a radio beside their label, the (i) out of the label of the box', function (): void {
    $renderer = app(FieldRenderer::class);

    $checkbox = $renderer->render((new FieldFactory)->checkbox('terms')->hint('Read them first.'), null, [], 'formData.terms')->render();
    $radio = $renderer->render((new FieldFactory)->radio('plan')->options(['free' => 'Free'])->hint('You can change it later.'), null, [], 'formData.plan')->render();

    expect($checkbox)->toContain('data-trama-tooltip="Read them first."')
        ->toMatch('#</label>\s*(?:<!--[^>]*-->\s*)*<button type="button" class="trama-hint"#')
        ->and($radio)->toContain('data-trama-tooltip="You can change it later."');
});

it('refuses a prefix or a suffix on a field that does not draw them, naming it and what to write instead', function (Closure $field, string $kind): void {
    expect(fn () => app(FieldRenderer::class)->render($field(new FieldFactory), null, [], 'formData.value'))
        ->toThrow(LogicException::class, "The field [value], at [formData.value], has a prefix or a suffix, which a {$kind} does not draw. A prefix and a suffix stand inside the box of a text field or of a select; say it in the label or in hint() instead.");
})->with([
    'a checkbox' => [fn (FieldFactory $field) => $field->checkbox('value')->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('R$')), 'checkbox'],
    'a radio' => [fn (FieldFactory $field) => $field->radio('value')->options(['a' => 'A'])->affix(AffixPosition::Suffix, fn (AffixStyle $affix) => $affix->text('%')), 'radio'],
    'a text area' => [fn (FieldFactory $field) => $field->textarea('value')->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->icon(Icon::User)), 'text area'],
    'a colour' => [fn (FieldFactory $field) => $field->color('value')->affix(AffixPosition::Suffix, fn (AffixStyle $affix) => $affix->icon(Icon::User)), 'color'],
    'a slider' => [fn (FieldFactory $field) => $field->slider('value')->affix(AffixPosition::Suffix, fn (AffixStyle $affix) => $affix->text('%')), 'slider'],
]);
