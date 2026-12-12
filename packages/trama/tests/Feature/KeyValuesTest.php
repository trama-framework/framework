<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;

/*
 * Keys and values: a piece that draws a map in two columns, a key and its
 * value in each line, named by its label.
 */

/** The lines drawn, as key => what its value says. */
function keyValuesDrawn(string $html): array
{
    preg_match_all('#<dt class="trama-key">(.*?)</dt><dd class="trama-key-value-text">(.*?)</dd>#', $html, $found, PREG_SET_ORDER);

    return array_column(array_map(static fn (array $line): array => [html_entity_decode($line[1]), html_entity_decode(strip_tags($line[2]))], $found), 1, 0);
}

it('draws a map as a key and its value in each line, in the order of the map, each written as it is', function (): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->keyValues(['plan' => 'team', 'seats' => 12, 'trial' => false, 'note' => null, '<b>' => '<i>'])->label('Metadata')])->render();

    expect(keyValuesDrawn($html))->toBe(['plan' => 'team', 'seats' => '12', 'trial' => 'false', 'note' => '-None', '<b>' => '<i>'])
        ->and($html)->toContain('<dt class="trama-display-label">Metadata</dt>', '&lt;b&gt;')
        ->not->toContain('trama-key-values-more');
});

it('shows the first lines of a long map, and says how many more it has', function (): void {
    $html = app(DisplayRenderer::class)->render([(new DisplayFactory)->keyValues(['a' => '1', 'b' => '2', 'c' => '3', 'd' => '4', 'e' => '5'], shown: 2)->label('Metadata')])->render();

    expect(array_keys(keyValuesDrawn($html)))->toBe(['a', 'b'])
        ->and($html)->toContain('<p class="trama-key-values-more">And 3 more.</p>');
});

it('draws a map that is null or empty as missing, and a grey bar in a skeleton', function (?array $entries): void {
    $display = new DisplayFactory;

    expect(app(DisplayRenderer::class)->render([$display->keyValues($entries)->label('Labels')])->render())->not->toContain('trama-key-values')->toContain('<span class="fi-sr-only">None</span>')
        ->and(app(DisplayRenderer::class)->skeleton([$display->keyValues(null)->label('Labels')], 'Loading')->render())->toContain('trama-skeleton-bar');
})->with(['null' => [null], 'empty' => [[]]]);

it('refuses to show fewer than one line', function (): void {
    expect(fn () => (new DisplayFactory)->keyValues([], shown: 0))
        ->toThrow(LogicException::class, 'Keys and values show at least 1 line, and were given 0.');
});
