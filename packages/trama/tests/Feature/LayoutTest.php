<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\FlatPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Layout\WrappedPage;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * Columns and sections: organisers that place blocks, and nest. Columns take
 * their proportions as a grid style, and stack on a narrow screen (see the
 * browser tests). The blocks that draw something are counted depth first, so
 * wrapping a block changes neither its place nor its names. Against the demo
 * API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * What each block of a page starts with that names it: its component, its key, its place or its table, and the
 * names it keeps in the address. Taken from the state the page hands the browser.
 *
 * @return list<array<string, mixed>>
 */
function namesOfTheBlocks(string $html): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    return array_map(static function (string $snapshot): array {
        $state = json_decode(html_entity_decode($snapshot, ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);

        return array_filter([
            'name' => $state['memo']['name'],
            'position' => $state['data']['position'] ?? null,
            'tableClass' => $state['data']['tableClass'] ?? null,
            'addressPrefix' => $state['data']['addressPrefix'] ?? null,
        ], static fn (mixed $value): bool => $value !== null);
    }, $found[1]);
}

/** The exception a page threw, under what wrapped it on the way out of a view. */
function thrownBy(Closure $open): ?Throwable
{
    try {
        $open();
    } catch (Throwable $thrown) {
        while ($thrown->getPrevious() !== null && ! $thrown instanceof LogicException) {
            $thrown = $thrown->getPrevious();
        }

        return $thrown;
    }

    return null;
}

it('places columns side by side with the proportions of widths() as a grid style, and draws every block in them', function (): void {
    $html = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect($html)->toContain('<div class="trama-columns" style="--trama-columns: minmax(0, 2fr) minmax(0, 1fr)">')
        ->and(substr_count($html, 'class="trama-columns"'))->toBe(1)
        ->and(valuesDrawn($html))->toHaveKey('Name')
        ->and($html)->toContain('data-trama-table-address=""', 'data-trama-table-address="event_"');
});

it('makes columns equal when no widths() is written', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->columns([$block->table(CustomerTable::class), $block->table(EventTable::class), $block->table(CustomerTable::class)]),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toContain('style="--trama-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr)"');
});

it('takes a proportion that is not a whole number', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->columns([$block->table(CustomerTable::class), $block->table(EventTable::class)])->widths([1.5, 1]),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toContain('style="--trama-columns: minmax(0, 1.5fr) minmax(0, 1fr)"');
});

it('draws a section as a box with its title, its blocks one under the other', function (): void {
    $html = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect($html)->toMatch('#<section class="fi-section fi-section-has-header trama-section">\s*<header class="fi-section-header">\s*<h2 class="fi-section-header-heading">Customers</h2>#')
        ->toContain('<h2 class="fi-section-header-heading">The third customer</h2>', '<h2 class="fi-section-header-heading">Events</h2>');
});

it('nests organisers in one another: a section in columns, columns in a section', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section('Outside', [
            $block->columns([
                $block->section('Left', [$block->table(CustomerTable::class)]),
                $block->table(EventTable::class),
            ])->widths([1, 3]),
        ]),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toMatch('#<h2 class="fi-section-header-heading">Outside</h2>.*--trama-columns: minmax\(0, 1fr\) minmax\(0, 3fr\).*<h2 class="fi-section-header-heading">Left</h2>.*trama-table-block.*trama-table-block#s');
});

it('keeps the names of every block when it is wrapped in columns and sections: its place, its key and its names in the address', function (): void {
    $flat = (string) $this->get('/layout/flat')->assertOk()->getContent();
    $wrapped = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect(namesOfTheBlocks($wrapped))->toBe(namesOfTheBlocks($flat))
        ->and(namesOfTheBlocks($flat))->toBe([
            ['name' => 'trama-table-block', 'tableClass' => CustomerTable::class, 'addressPrefix' => ''],
            ['name' => 'trama-display-block', 'position' => 1],
            ['name' => 'trama-table-block', 'tableClass' => EventTable::class, 'addressPrefix' => 'event_'],
        ]);

    preg_match_all('/wire:key="([^"]+)"/', $flat, $flatKeys);
    preg_match_all('/wire:key="([^"]+)"/', $wrapped, $wrappedKeys);

    expect(array_values(array_filter($wrappedKeys[1], static fn (string $key): bool => str_starts_with($key, 'block-'))))
        ->toBe(array_values(array_filter($flatKeys[1], static fn (string $key): bool => str_starts_with($key, 'block-'))));
});

it('keeps the name of a display in the record when it is wrapped: the debug panel says the same', function (): void {
    config()->set('footers', []);
    $this->get('/layout/flat')->assertOk();
    $this->get('/layout/wrapped')->assertOk();

    $records = config('footers');

    expect(array_map(static fn ($run): string => $run->block, $records[0]->blocks))
        ->toBe([CustomerTable::class, FlatPage::class.'::display(1)', EventTable::class])
        ->and(array_map(static fn ($run): string => $run->block, $records[1]->blocks))
        ->toBe([CustomerTable::class, WrappedPage::class.'::display(1)', EventTable::class]);
});

it('draws a display wrapped in a section again, on an update, from its place counted depth first', function (): void {
    $html = (string) $this->get('/layout/wrapped')->assertOk()->getContent();
    $display = snapshotsOf($html)[1];

    $answer = onTheTable($display, '$refresh');

    expect(valuesDrawn((string) $answer->json('components.0.effects.html')))->toBe(valuesDrawn($html));
});

it('refuses widths() of a count other than the blocks of the columns, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->columns([$block->table(CustomerTable::class), $block->table(EventTable::class)])->widths([2, 1, 1]),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has columns of 2 blocks with 3 widths. widths() gives one proportion a block, in their order: widths([2, 1]) for two blocks.');
});

it('refuses a proportion below 1, naming the page', function (mixed $width, string $written): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->columns([$block->table(CustomerTable::class), $block->table(EventTable::class)])->widths([2, $width]),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class."] has columns with the width [{$written}]. A width is a proportion of 1 or more: widths([2, 1]) makes the first column twice as wide as the second.");
})->with([
    'a half' => [0.5, '0.5'],
    'nothing' => [0, '0'],
    'below nothing' => [-1, '-1'],
    'a text' => ['1fr', "'1fr'"],
]);

it('refuses a section with no block, naming the page and the section', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class),
        $block->section('Nothing here', []),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class."] has the section [Nothing here] with no block. A section groups at least one block: \$block->section('Nothing here', [\$block->table(...)]).");
});

it('refuses columns with no block, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->columns([])]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has columns with no block. Columns place at least one block, one a column.');
});

it('refuses, inside an organiser, something that is not a block, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->section('Odd', [new stdClass])]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has a block Trama cannot draw, a [stdClass]. A page builds its blocks with the block factory.');
});

it('refuses a layout before any block is drawn: nothing is asked of an API', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('Name', $customer->name)])->record(CustomerSource::class, '1')->withPage(),
        $block->section('Nothing here', []),
    ]);

    $paths = pathsAskedFromHere();

    thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'));

    expect($paths->getArrayCopy())->toBe([]);
});
