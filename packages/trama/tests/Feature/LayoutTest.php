<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Screen;
use Trama\Screen\VerticalAlignment;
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

    // The place of a page opened over this one is on every page, and is no block.
    $found[1] = array_values(array_filter($found[1], static fn (string $snapshot): bool => ! str_contains(html_entity_decode($snapshot, ENT_QUOTES), '"name":"trama-page-over-host"')));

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

it('places a grid of blocks in a box it measures, its columns and the span of each item as custom properties, and draws every block in it', function (): void {
    $html = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect($html)->toContain('<div class="trama-grid-box">', '<div class="trama-grid trama-grid-medium" style="--trama-grid-medium: 3">', '<div class="trama-grid-item trama-span-medium" style="--trama-span-medium: 2">')
        ->and(substr_count($html, '<div class="trama-grid-box">'))->toBe(1)
        ->and(valuesDrawn($html))->toHaveKey('Name')
        ->and($html)->toContain('data-trama-table-address=""', 'data-trama-table-address="event_"');
});

it('gives a grid with no columns() as many equal columns as items, from Screen::Medium', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class), $block->table(CustomerTable::class)])->columns(3, from: Screen::Medium),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toContain('<div class="trama-grid trama-grid-medium" style="--trama-grid-medium: 3">');
});

it('gives a grid its columns at each width written, and each item its span and its start at each width', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->table(CustomerTable::class)->span(2, from: Screen::Large)->spanFull(),
            $block->table(EventTable::class)->start(2)->span(3, from: Screen::ExtraLarge),
        ])->columns(2, from: Screen::Small)->columns(4, from: Screen::ExtraLarge)->verticalAlignment(VerticalAlignment::Center),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('<div class="trama-grid trama-grid-small trama-grid-extra-large trama-vertical-align-center" style="--trama-grid-small: 2; --trama-grid-extra-large: 4">')
        ->toContain('<div class="trama-grid-item trama-span-large trama-grid-full" style="--trama-span-large: 2">')
        // A start with no screen holds on every screen, as col-start-2 of CSS.
        ->toContain('<div class="trama-grid-item trama-span-extra-large trama-start-base" style="--trama-span-extra-large: 3; --trama-start-base: 2">');
});

it('writes a grid and its items as CSS writes them: with no screen on every screen, with a screen from it up', function (Closure $grid, string $gridClasses, string $gridStyle, string $itemClasses, string $itemStyle): void {
    config()->set('layout-blocks', static fn ($block): array => [$grid($block)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    // What says nothing writes no style: the attribute is not there.
    $style = static fn (string $written): string => $written === '' ? '' : ' style="'.$written.'"';

    expect($html)->toContain('<div class="'.$gridClasses.'"'.$style($gridStyle).'>')
        ->toContain('<div class="'.$itemClasses.'"'.$style($itemStyle).'>');
})->with([
    // grid-cols-3, and a span of col-span-2.
    'columns and a span on every screen' => [
        static fn ($block) => $block->grid([$block->table(CustomerTable::class)->span(2), $block->table(EventTable::class)])->columns(3),
        'trama-grid trama-grid-base', '--trama-grid-base: 3', 'trama-grid-item trama-span-base', '--trama-span-base: 2',
    ],
    // md:grid-cols-3, and md:col-span-2: one column under Screen::Medium, the span with it.
    'columns and a span from a screen' => [
        static fn ($block) => $block->grid([$block->table(CustomerTable::class)->span(2, from: Screen::Medium), $block->table(EventTable::class)])->columns(3, from: Screen::Medium),
        'trama-grid trama-grid-medium', '--trama-grid-medium: 3', 'trama-grid-item trama-span-medium', '--trama-span-medium: 2',
    ],
    // md:grid-cols-3 and col-span-2: the span holds on every screen, also where the grid is one column, as in CSS.
    'columns from a screen and a span on every screen' => [
        static fn ($block) => $block->grid([$block->table(CustomerTable::class)->span(2), $block->table(EventTable::class)])->columns(3, from: Screen::Medium),
        'trama-grid trama-grid-medium', '--trama-grid-medium: 3', 'trama-grid-item trama-span-base', '--trama-span-base: 2',
    ],
    // grid-cols-2 md:grid-cols-4, col-span-2 lg:col-span-1 and col-start-2 xl:col-start-3.
    'each on every screen and from screens' => [
        static fn ($block) => $block->grid([
            $block->table(CustomerTable::class)->span(2)->span(1, from: Screen::Large)->start(2)->start(3, from: Screen::ExtraLarge),
            $block->table(EventTable::class),
        ])->columns(2)->columns(4, from: Screen::Medium),
        'trama-grid trama-grid-base trama-grid-medium', '--trama-grid-base: 2; --trama-grid-medium: 4',
        'trama-grid-item trama-span-base trama-span-large trama-start-base trama-start-extra-large', '--trama-span-base: 2; --trama-span-large: 1; --trama-start-base: 2; --trama-start-extra-large: 3',
    ],
    // With no columns(): one column, as a grid of CSS with no template.
    'no columns' => [
        static fn ($block) => $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class)]),
        'trama-grid', '', 'trama-grid-item', '',
    ],
]);

it('draws a section as a box with its title, its blocks one under the other', function (): void {
    $html = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect($html)->toMatch('#<section class="fi-section fi-section-has-header trama-section">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->\s*)?<header class="fi-section-header">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->\s*)?<h2 class="fi-section-header-heading">Customers</h2>#')
        ->toContain('<h2 class="fi-section-header-heading">The third customer</h2>', '<h2 class="fi-section-header-heading">Events</h2>');
});

it('nests organisers in one another: a section in a grid, a grid in a section', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([
            $block->grid([
                $block->section([$block->table(CustomerTable::class)])->title('Left'),
                $block->table(EventTable::class)->span(3, from: Screen::Medium),
            ])->columns(4, from: Screen::Medium),
        ])->title('Outside'),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toMatch('#<h2 class="fi-section-header-heading">Outside</h2>.*--trama-grid-medium: 4.*<h2 class="fi-section-header-heading">Left</h2>.*trama-table-block.*--trama-span-medium: 3.*trama-table-block#s');
});

it('keeps the names of every block when it is wrapped in a grid and sections: its place, its key and its names in the address', function (): void {
    $flat = (string) $this->get('/layout/flat')->assertOk()->getContent();
    $wrapped = (string) $this->get('/layout/wrapped')->assertOk()->getContent();

    expect(namesOfTheBlocks($wrapped))->toBe(namesOfTheBlocks($flat))
        ->and(namesOfTheBlocks($flat))->toBe([
            ['name' => 'trama-table-block', 'position' => 0, 'addressPrefix' => ''],
            ['name' => 'trama-display-block', 'position' => 1],
            ['name' => 'trama-table-block', 'position' => 2, 'addressPrefix' => 'event_'],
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

it('refuses a grid that makes no sense, naming the page', function (Closure $blocks, string $message): void {
    config()->set('layout-blocks', $blocks);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())->toBe(str_replace('{page}', ConfiguredLayoutPage::class, $message));
})->with([
    'no block' => [static fn ($block): array => [$block->grid([])], 'The page [{page}] has a grid with no block. A grid places at least one block.'],
    'no column' => [static fn ($block): array => [$block->grid([$block->table(CustomerTable::class)])->columns(0, from: Screen::Small)], 'The page [{page}] has a grid of 0 columns. A grid has at least one column: ->columns(3, from: Screen::Medium).'],
    'a span wider than the grid ever is' => [static fn ($block): array => [$block->grid([$block->table(CustomerTable::class)->span(4, from: Screen::Large), $block->table(EventTable::class)])->columns(2, from: Screen::Small)->columns(3, from: Screen::Large)], 'The page [{page}] has a block of a grid that takes 4 columns, and the grid has at most 3. A block takes from 1 column to the most the grid has: write ->span(3) or fewer, or give the grid more columns.'],
    'a span of no column' => [static fn ($block): array => [$block->grid([$block->table(CustomerTable::class)->span(0)])->columns(1, from: Screen::Medium)], 'The page [{page}] has a block of a grid that takes 0 columns, and the grid has at most 1. A block takes from 1 column to the most the grid has: write ->span(1) or fewer, or give the grid more columns.'],
    'a start past the grid' => [static fn ($block): array => [$block->grid([$block->table(CustomerTable::class)->start(5)])->columns(4, from: Screen::Medium)], 'The page [{page}] has a block of a grid that begins at the column 5, and the grid has at most 4. A block begins at a column from 1 to the most the grid has.'],
]);

it('refuses a section with no block, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class),
        $block->section([])->title('Nothing here'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has a section with nothing in it. A section groups at least one block: $block->section([$block->table(...)]).');
});

it('refuses, inside an organiser, something that is not a block, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->section([new stdClass])->title('Odd')]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has a block Trama cannot draw, a [stdClass]. A page builds its blocks with the block factory.');
});

it('refuses a layout before any block is drawn: nothing is asked of an API', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])->record(CustomerSource::class, '1')->withPage(),
        $block->section([])->title('Nothing here'),
    ]);

    $paths = pathsAskedFromHere();

    thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'));

    expect($paths->getArrayCopy())->toBe([]);
});
