<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\SortDirection;
use Trama\Screen\ByScreen;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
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
        $columns = $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class)]);

        return [$stretch ? $columns->stretch() : $columns];
    });

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid'))->toBe([$stretch ? 'trama-grid trama-grid-medium trama-grid-stretch' : 'trama-grid trama-grid-medium']);
})->with(['stretched' => [true], 'by default' => [false]]);

it('does not pass stretch to the grids inside: each one chooses', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->section('Outside', [
                $block->grid([$block->table(CustomerTable::class), $block->table(EventTable::class)]),
            ]),
            $block->grid([$block->section('Inside', [$block->table(CustomerTable::class)])])->stretch(),
        ])->stretch(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid'))->toBe(['trama-grid trama-grid-medium trama-grid-stretch', 'trama-grid trama-grid-medium', 'trama-grid trama-grid-medium trama-grid-stretch']);
});

it('keeps stretch when the grid comes with its page, and comes with the page when it stretches', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([$block->table(CustomerTable::class)])->stretch()->withPage(),
        $block->grid([$block->table(EventTable::class)])->withPage()->stretch(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid'))->toBe(['trama-grid trama-grid-medium trama-grid-stretch', 'trama-grid trama-grid-medium trama-grid-stretch'])
        ->and(lazyBlocksOf($html))->toBe([]);
});

it('stretches a grid inside a display, in its skeleton as once it loaded', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->grid([
                $block->section('Customer', [$display->value('Name', $customer?->name)]),
                $block->section('Contact', [$display->value('Email', $customer?->email), $display->value('Id', $customer?->id)]),
            ])->stretch(),
        ])->record(CustomerSource::class, '1'),
    ]);

    $skeleton = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($skeleton)[0])->json('components.0.effects.html');

    expect($skeleton)->toContain('trama-skeleton', '<div class="trama-grid trama-grid-medium trama-grid-stretch"')
        ->and($loaded)->toContain('<div class="trama-grid trama-grid-medium trama-grid-stretch"', 'Ada Lovelace');
});

it('places what a section of the page holds at the top by default, or where it says', function (?VerticalAlignment $alignment, string $class): void {
    config()->set('layout-blocks', static function ($block) use ($alignment): array {
        $section = $block->section('Customers', [$block->table(CustomerTable::class)]);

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
        $block->section('Customers', [$block->table(CustomerTable::class)])->verticalAlignment(VerticalAlignment::Bottom)->flush()->withPage(),
    ]);

    expect(classesOf((string) $this->get('/layout/any')->assertOk()->getContent(), 'fi-section'))
        ->toBe(['fi-section fi-section-has-header trama-section trama-section-flush trama-vertical-align-bottom']);
});

it('places what a section inside a display holds, and what the display holds, where they say', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->section('Customer', [$display->value('Name', $customer?->name)])->verticalAlignment(VerticalAlignment::Center),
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

it('places the content of each cell of a text column at the top by default, or where the column says, for every row or for each', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('name'),
        $column->text('state')->verticalAlignment(VerticalAlignment::Center),
        $column->text('owner')->verticalAlignment(fn (array $row): VerticalAlignment => $row['id'] === '1' ? VerticalAlignment::Bottom : VerticalAlignment::Top),
    ], [
        ['id' => '1', 'name' => 'loom', 'state' => 'Open', 'owner' => 'acme'],
        ['id' => '2', 'name' => 'notes', 'state' => 'Closed', 'owner' => 'acme-ana'],
    ]);

    preg_match_all('#<td class="([^"]*)"#', $html, $cells);

    expect($cells[1])->toBe([
        'fi-ta-cell', 'fi-ta-cell trama-vertical-align-center', 'fi-ta-cell trama-vertical-align-bottom',
        'fi-ta-cell', 'fi-ta-cell trama-vertical-align-center', 'fi-ta-cell',
    ]);
});

it('refuses a vertical alignment whose function answers something that is not one, naming the column', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->text('state')->verticalAlignment(fn (array $row): string => 'middle')], [['id' => '1', 'state' => 'Open']]))
        ->toThrow(LogicException::class, 'The column [state] has a vertical alignment whose function answered something that is not a VerticalAlignment: a string.');
});

it('draws an avatar and its text as two columns, the text in its own, wherever the container places them', function (VerticalAlignment $alignment): void {
    $display = new DisplayFactory;
    $column = new ColumnFactory;
    $long = 'Ada Augusta King, Countess of Lovelace, who wrote the first program';

    $value = app(DisplayRenderer::class)->render([$display->value('Signed in as', $long)->avatar(null)], alignment: new ByScreen($alignment))->render();
    $cell = aTableOf([$column->text('name')->avatar('picture')->verticalAlignment($alignment)], [['id' => '1', 'name' => $long, 'picture' => null]]);

    expect($value)->toMatch('#<dd class="trama-display-text [^"]* trama-with-avatar"><span class="trama-avatar trama-avatar-circle" aria-hidden="true"><span class="trama-avatar-initials">AA</span></span><span class="trama-with-avatar-text">'.preg_quote(e($long), '#').'</span></dd>#')
        ->and($cell)->toMatch('#<td class="fi-ta-cell'.($alignment === VerticalAlignment::Top ? '' : ' trama-vertical-align-'.strtolower($alignment->name)).'"><div class="fi-ta-col">\s*<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-with-avatar"><span class="trama-avatar trama-avatar-circle" aria-hidden="true"><span class="trama-avatar-initials">AA</span></span><span class="trama-with-avatar-text">'.preg_quote(e($long), '#').'</span></div>#');

    // The avatar has no alignment of its own: the display, its container, says it.
    if ($alignment === VerticalAlignment::Top) {
        expect($value)->not->toContain('trama-vertical-align-');
    } else {
        expect(classesOf($value, 'trama-display')[0])->toEndWith('trama-vertical-align-'.strtolower($alignment->name));
    }
})->with([
    'at the top' => [VerticalAlignment::Top],
    'in the middle' => [VerticalAlignment::Center],
    'at the bottom' => [VerticalAlignment::Bottom],
]);

it('draws a value with no avatar, and a cell with none, as before: one text, no columns', function (): void {
    $display = new DisplayFactory;
    $column = new ColumnFactory;

    expect(app(DisplayRenderer::class)->render([$display->value('Name', 'Ada')])->render())->toContain('<dd class="trama-display-text trama-display-size-medium trama-display-weight-normal trama-display-color-default">Ada</dd>')
        ->and(aTableOf([$column->text('name')], [['id' => '1', 'name' => 'Ada']]))->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">Ada</div>')->not->toContain('trama-with-avatar');
});

it('draws in the skeleton of a table that loads apart the arrow of the order it starts in', function (): void {
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));
    config()->set('layout-blocks', static fn ($block): array => [$block->table(SortedTable::class)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('trama-skeleton')
        ->toMatch('#<th scope="col" class="fi-ta-header-cell fi-ta-header-cell-sorted">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?<span class="fi-ta-header-cell-sort-btn">Created at#')
        ->toMatch('#<th scope="col" class="fi-ta-header-cell">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?<span class="fi-ta-header-cell-sort-btn">Name#');
});
