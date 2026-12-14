<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\SortDirection;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Screen;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Configured\SortedTable;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * Grids that stretch their items, containers that place what they hold
 * in the height they have left, and an avatar beside its text as a column of
 * its own. How they look is in the browser tests; here, what is drawn.
 * Against the demo API: customer 1 is Ada Lovelace.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The class attribute of every element with this class, in the order of the page. */
function classesOf(string $html, string $class): array
{
    preg_match_all('#class="((?:[^"]* )?'.preg_quote($class, '#').'(?: [^"]*)?)"#', $html, $found);

    return $found[1];
}

it('stretches the items of a grid only when it says so', function (bool $stretch): void {
    config()->set('layout-blocks', static function ($block) use ($stretch): array {
        $columns = $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class)])->columns(2, from: Screen::Medium);

        return [$stretch ? $columns->verticalAlignment(VerticalAlignment::Stretch) : $columns];
    });

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid'))->toBe([$stretch ? 'trama-grid trama-grid-medium trama-vertical-align-stretch' : 'trama-grid trama-grid-medium']);
})->with(['stretched' => [true], 'by default' => [false]]);

it('does not pass stretch to the grids inside: each one chooses', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->section([
                $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class)])->columns(2, from: Screen::Medium),
            ])->title('Outside'),
            $block->grid([$block->section([$block->table(CustomerTable::class)])->title('Inside')])->columns(1, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
        ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    // The grids alone: the body of a section is a grid too, and says nothing here.
    $grids = array_values(array_filter(classesOf($html, 'trama-grid'), static fn (string $classes): bool => str_starts_with($classes, 'trama-grid')));

    expect($grids)->toBe(['trama-grid trama-grid-medium trama-vertical-align-stretch', 'trama-grid trama-grid-medium', 'trama-grid trama-grid-medium trama-vertical-align-stretch'])
        ->and(classesOf($html, 'trama-section-content'))->toBe(array_fill(0, 2, 'fi-section-content trama-section-content trama-grid'));
});

it('keeps stretch when the grid comes with its page, and comes with the page when it stretches', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([$block->table(CustomerTable::class)])->columns(1, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch)->withPage(),
        $block->grid([$block->table(EventTable::class)])->columns(1, from: Screen::Medium)->withPage()->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid'))->toBe(['trama-grid trama-grid-medium trama-vertical-align-stretch', 'trama-grid trama-grid-medium trama-vertical-align-stretch'])
        ->and(lazyBlocksOf($html))->toBe([]);
});

it('stretches what a display holds when the display says so, in its skeleton as once it loaded, and a section gives the height it is given to its body', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
                $display->section([$display->text($customer?->name)->label('Name')])->title('Customer')->verticalAlignment(VerticalAlignment::Center),
            ])->record(CustomerSource::class, '1')->verticalAlignment(VerticalAlignment::Stretch),
            $block->table(CustomerTable::class),
        ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    $skeleton = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($skeleton)[0])->json('components.0.effects.html');

    foreach ([$skeleton, $loaded] as $html) {
        expect(classesOf($html, 'trama-display')[0])->toEndWith('trama-vertical-align-stretch')
            ->and(classesOf($html, 'fi-section'))->toBe(['fi-section fi-section-has-header trama-section trama-vertical-align-center']);
    }

    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    // The display gives its height to what it holds, and a section the height it has to its body, wherever it stands.
    expect($built)->toMatch('#\.trama-display\.trama-vertical-align-stretch\s*>\s*\.trama-display-content\s*\{[^}]*align-content:\s*stretch[^}]*align-items:\s*stretch#')
        ->toMatch('#(?<![\w-])\.trama-section\s*>\s*\.fi-section-content-ctn\s*>\s*\.fi-section-content\s*\{\s*flex:\s*(?:1 1 )?auto#')
        ->toMatch('#(?<![\w-])\.trama-section\s*>\s*\.fi-section-content-ctn\s*\{[^}]*flex:\s*(?:1 1 )?auto#');
});

it('places each item of a section with columns in the height of its row as its vertical alignment says, on every screen and from each screen', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    foreach (['', ...array_map(static fn (Screen $screen): string => $screen->key().'-', Screen::cases())] as $screen) {
        foreach (['top' => 'start', 'center' => 'center', 'bottom' => 'end', 'stretch' => 'stretch'] as $alignment => $place) {
            expect($built)->toMatch('#\.trama-'.$screen.'vertical-align-'.$alignment.'\s*>\s*\.fi-section-content-ctn\s*>\s*\.trama-section-content[^{]*\{\s*align-content:\s*'.$place.';\s*align-items:\s*'.$place.';?\s*\}#');
        }
    }
});

it('places what a section of the page holds at the top by default, or where it says', function (?VerticalAlignment $alignment, string $class): void {
    config()->set('layout-blocks', static function ($block) use ($alignment): array {
        $section = $block->section([$block->table(CustomerTable::class)])->title('Customers');

        return [$alignment === null ? $section : $section->verticalAlignment($alignment)];
    });

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'fi-section'))->toBe([trim('fi-section fi-section-has-header trama-section '.$class)]);
})->with([
    'by default' => [null, ''],
    'at the top' => [VerticalAlignment::Top, ''],
    'in the middle' => [VerticalAlignment::Center, 'trama-vertical-align-center'],
    'at the bottom' => [VerticalAlignment::Bottom, 'trama-vertical-align-bottom'],
]);

it('keeps the alignment of a section that is flush or comes with its page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->table(CustomerTable::class)])->title('Customers')->verticalAlignment(VerticalAlignment::Bottom)->flush()->withPage(),
    ]);

    expect(classesOf((string) $this->get('/layout/any')->assertOk()->getContent(), 'fi-section'))
        ->toBe(['fi-section fi-section-has-header trama-section trama-section-flush trama-vertical-align-bottom']);
});

it('places what a section inside a display holds, and what the display holds, where they say', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->section([$display->text($customer?->name)->label('Name')])->title('Customer')->verticalAlignment(VerticalAlignment::Center),
        ])->record(CustomerSource::class, '1')->verticalAlignment(VerticalAlignment::Bottom),
    ]);

    $skeleton = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($skeleton)[0])->json('components.0.effects.html');

    foreach ([$skeleton, $loaded] as $html) {
        expect(classesOf($html, 'trama-display')[0])->toEndWith('trama-vertical-align-bottom')
            ->and(classesOf($html, 'fi-section'))->toBe(['fi-section fi-section-has-header trama-section trama-vertical-align-center']);
    }
});

it('places what a table holds in its frame where its block says, in its skeleton and once it loaded, apart or with its page', function (bool $withPage): void {
    config()->set('layout-blocks', static function ($block) use ($withPage): array {
        $table = $block->table(CustomerTable::class)->verticalAlignment(VerticalAlignment::Center);

        return [$block->table(EventTable::class), $withPage ? $table->withPage() : $table];
    });

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $drawn = $withPage ? $html : (string) load(lazyBlocksOf($html)[1])->json('components.0.effects.html');

    expect(classesOf($drawn, 'fi-ta'))->toContain('fi-ta trama-vertical-align-center')
        // The other table says nothing, and is at the top.
        ->and(classesOf($html, 'fi-ta')[0])->toBe('fi-ta trama-skeleton');

    if (! $withPage) {
        expect(classesOf($html, 'fi-ta')[1])->toBe('fi-ta trama-skeleton trama-vertical-align-center');
    }
})->with(['loads apart' => [false], 'comes with its page' => [true]]);

it('places the content of each cell of a column at the top by default, or where the column says, on every screen and from a screen', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('name'),
        $column->text('state')->verticalAlignment(VerticalAlignment::Center),
        $column->text('owner')->verticalAlignment(VerticalAlignment::Bottom, from: Screen::Medium),
    ], [
        ['id' => '1', 'name' => 'loom', 'state' => 'Open', 'owner' => 'acme'],
        ['id' => '2', 'name' => 'notes', 'state' => 'Closed', 'owner' => 'acme-ana'],
    ]);

    preg_match_all('#<td class="([^"]*)"#', $html, $cells);

    expect($cells[1])->toBe([
        'fi-ta-cell', 'fi-ta-cell trama-vertical-align-center', 'fi-ta-cell trama-medium-vertical-align-bottom',
        'fi-ta-cell', 'fi-ta-cell trama-vertical-align-center', 'fi-ta-cell trama-medium-vertical-align-bottom',
    ]);
});

it('draws a text under its label, and a cell, as one text', function (): void {
    $display = new DisplayFactory;
    $column = new ColumnFactory;

    expect(app(DisplayRenderer::class)->render([$display->text('Ada')->label('Name')])->render())->toContain('<dd class="trama-display-text">Ada</dd>')
        ->and(aTableOf([$column->text('name')], [['id' => '1', 'name' => 'Ada']]))->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">Ada</div>');
});

it('draws in the skeleton of a table that loads apart the arrow of the order it starts in', function (): void {
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));
    config()->set('layout-blocks', static fn ($block): array => [$block->table(SortedTable::class)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('trama-skeleton')
        ->toMatch('#<th scope="col" class="fi-ta-header-cell fi-ta-header-cell-sorted">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?<span class="fi-ta-header-cell-sort-btn">Created at#')
        ->toMatch('#<th scope="col" class="fi-ta-header-cell">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?<span class="fi-ta-header-cell-sort-btn">Name#');
});
