<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Grammar;

/*
 * Code in a display: the text as it is written, in a monospaced box, escaped
 * as any value and not coloured by language.
 */

it('draws code as it is written, its spaces and its lines kept, escaped', function (): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->code('Payload', "{\n    \"tag\": \"<b>\"\n}")])->render();

    expect($html)->toContain("<pre class=\"trama-code\"><code>{\n    &quot;tag&quot;: &quot;&lt;b&gt;&quot;\n}</code></pre>")
        ->not->toContain('<b>');
});

it('draws code that is null or empty as missing, and a grey bar in a skeleton', function (?string $code): void {
    $display = new DisplayFactory;

    expect(app(DisplayRenderer::class)->render([$display->code('Payload', $code)])->render())->not->toContain('trama-code')->toContain('<span class="fi-sr-only">None</span>')
        ->and(app(DisplayRenderer::class)->skeleton([$display->code('Payload', null)], 'Loading')->render())->not->toContain('trama-code')->toContain('trama-skeleton-bar');
})->with(['null' => [null], 'empty' => ['']]);

it('keeps a script a text, with no grammar and with one', function (?Grammar $grammar): void {
    $value = (new DisplayFactory)->code('Payload', '{"note": "<script>alert(1)</script>"}');

    $html = app(DisplayRenderer::class)->render([$grammar === null ? $value : $value->grammar($grammar)])->render();

    // No tag of a script reaches the page; its text does, as it was written, whatever the colours cut it into.
    expect($html)->not->toContain('<script')
        ->and(html_entity_decode(strip_tags($html)))->toContain('<script>alert(1)</script>');
})->with(['no grammar' => [null], 'JSON' => [Grammar::Json], 'HTML' => [Grammar::Html]]);

it('colours code by its language, in the light theme and in the dark one, inside the box of the panel', function (): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->code('Payload', '{"id": 1042}')->grammar(Grammar::Json)])->render();

    expect($html)->toContain('<pre class="trama-code phiki language-json', 'data-language="json"', '--phiki-dark-color:')
        ->toMatch('#<span class="token" style="color: \#[0-9a-f]{6};--phiki-dark-color: \#[0-9a-f]{6};">1042</span>#');
});

it('draws code with no grammar as it is written, with no colour', function (): void {
    expect(app(DisplayRenderer::class)->render([(new DisplayFactory)->code('Payload', '{"id": 1042}')])->render())
        ->toContain('<pre class="trama-code"><code>{&quot;id&quot;: 1042}</code></pre>')->not->toContain('phiki');
});

it('refuses grammar() on a value of text, naming it', function (): void {
    expect(fn () => app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Payload', '{}')->grammar(Grammar::Json)])->render())
        ->toThrow(LogicException::class, "The value [Payload] of a display has grammar(), which is of code: write it as \$display->code('Payload', ...)->grammar(...).");
});
