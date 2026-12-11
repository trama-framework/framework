<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;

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
