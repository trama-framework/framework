<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * A row and a stack: one container, in a display, on a page and in a cell,
 * that holds pieces, grids, other containers and, on a page, blocks. What is
 * drawn here; how it looks, its alignment and the row that stacks under a
 * screen, in the browser tests. Against the demo API: customer 1 is Ada
 * Lovelace.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The HTML of a display with these items, as it loads apart. */
function aDisplayHolding(Closure $items): string
{
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $items($display, $customer))->record(CustomerSource::class, '1')->withPage(),
    ]);

    return withoutMarks((string) test()->get('/layout/any')->assertOk()->getContent());
}

/** The HTML without the marks Blade leaves around each block of a loop. */
function withoutMarks(string $html): string
{
    return (string) preg_replace('#<!--\[if (?:END)?BLOCK\]><!\[endif\]-->#', '', $html);
}

it('draws a row and a stack of a display as one container, its items in the order written', function (): void {
    $html = aDisplayHolding(fn (DisplayFactory $display, ?Customer $customer): array => [
        $display->row([$display->avatar(null, (string) $customer?->name), $display->text((string) $customer?->name)]),
        $display->stack([$display->text('First'), $display->text('Second')]),
    ]);

    expect($html)->toMatch('#<div class="trama-container trama-row">\s*<div class="trama-display-piece"><span class="trama-avatar[^"]*"[^>]*><span class="trama-avatar-initials">AL</span></span></div>\s*<div class="trama-display-piece">.*?Ada Lovelace.*?</div>\s*</div>#s')
        ->toMatch('#<div class="trama-container trama-stack">\s*<div class="trama-display-piece">.*?First.*?</div>\s*<div class="trama-display-piece">.*?Second.*?</div>\s*</div>#s');
});

it('writes a row from a screen as a stack that becomes a row from that screen', function (Screen $screen): void {
    $html = aDisplayHolding(fn (DisplayFactory $display): array => [
        $display->row([$display->text('A'), $display->text('B')], from: $screen),
    ]);

    expect(classesOf($html, 'trama-container'))->toBe(['trama-container trama-stack trama-'.$screen->key().'-row']);
})->with([Screen::Small, Screen::Medium, Screen::Large, Screen::ExtraLarge]);

it('gives a container its alignments and its gap, on every screen and from each screen written', function (): void {
    $html = aDisplayHolding(fn (DisplayFactory $display): array => [
        $display->stack([$display->text('A')])
            ->horizontalAlignment(HorizontalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large)
            ->verticalAlignment(VerticalAlignment::Bottom, from: Screen::Medium)
            ->gap(Size::Small)->gap(Size::ExtraLarge, from: Screen::Medium),
        $display->row([$display->text('B')])->verticalAlignment(VerticalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Right),
    ]);

    expect(classesOf($html, 'trama-container'))->toBe([
        'trama-container trama-stack trama-align-center trama-large-align-left trama-medium-vertical-align-bottom trama-gap-small trama-medium-gap-extra-large',
        'trama-container trama-row trama-align-right trama-vertical-align-center',
    ]);
});

it('nests containers and sections in a display, each value in its own place', function (): void {
    $html = aDisplayHolding(fn (DisplayFactory $display, ?Customer $customer): array => [
        $display->row([
            $display->avatar(null, (string) $customer?->name),
            $display->stack([
                $display->text($customer?->name)->label('Name'),
                $display->section([$display->text('Lisbon')->label('City'), $display->text('Portugal')->label('Country')])->columns(2),
            ]),
        ]),
    ]);

    expect($html)->toMatch('#<div class="trama-container trama-row">.*?<div class="trama-container trama-stack">.*?Ada Lovelace.*?<div class="fi-section-content trama-section-content trama-grid trama-grid-base"[^>]*>.*?Lisbon.*?Portugal#s');
});

it('draws a stack of the blocks of a page, and a row of pieces among them', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->table(CustomerTable::class),
            $block->stack([$block->table(EventTable::class), $block->text('Under the events')]),
        ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
        $block->row([$block->text('Left'), $block->text('Right')])->gap(Size::Medium),
    ]);

    $html = withoutMarks((string) $this->get('/layout/any')->assertOk()->getContent());

    expect($html)->toMatch('#<div class="trama-container trama-stack">\s*<div[^>]*wire:[^>]*>.*?<p class="trama-piece-text[^"]*">Under the events</p>\s*</div>#s')
        ->toMatch('#<div class="trama-container trama-row trama-gap-medium">\s*<p class="trama-piece-text[^"]*">Left</p>\s*<p class="trama-piece-text[^"]*">Right</p>\s*</div>#s');
});

it('draws a row in a cell, its pieces in it', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([$column->raw('name', fn (CellFactory $cell, array $row): array => [
        $cell->row([$cell->avatar(null, $row['name']), $cell->text($row['name'])])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
    ])], [['id' => '1', 'name' => 'Ada Lovelace']]);

    expect($html)->toMatch('#<div class="trama-container trama-row trama-vertical-align-center trama-gap-small"><span class="trama-avatar[^"]*"[^>]*><span class="trama-avatar-initials">AL</span></span>Ada Lovelace</div>#');
});

it('refuses a grid in a cell, straight in it, in a row or a stack and in a section, saying what to write', function (Closure $pieces): void {
    $column = new ColumnFactory;

    expect(method_exists(CellFactory::class, 'grid'))->toBeFalse()
        ->and(fn () => aTableOf([$column->raw('name', $pieces)], [['id' => '1', 'name' => 'Ada Lovelace']]))
        ->toThrow(LogicException::class, 'A cell of a table has a grid. A cell has no grid: a grid is of a page only. For items side by side, write $cell->row([...]); one under the other, $cell->stack([...]).');
})->with([
    'straight in the cell' => [fn (CellFactory $cell): array => [(new BlockFactory)->grid([$cell->text('Ada')])]],
    'in a row' => [fn (CellFactory $cell): array => [$cell->row([(new BlockFactory)->grid([$cell->text('Ada')])])]],
    'in a stack' => [fn (CellFactory $cell): array => [$cell->stack([(new BlockFactory)->grid([$cell->text('Ada')])])]],
    'in a section' => [fn (CellFactory $cell): array => [$cell->section([(new BlockFactory)->grid([$cell->text('Ada')])])]],
]);

it('gives a grid of a page and the body of a section in a display the same classes of their horizontal alignment, on every screen and from a screen', function (): void {
    $aligned = static fn ($organiser) => $organiser->columns(2)
        ->horizontalAlignment(HorizontalAlignment::Right)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium);

    config()->set('layout-blocks', static fn ($block): array => [
        $aligned($block->grid([$block->image(null, 'Acme'), $block->text('Acme')])),
        $block->display(fn (DisplayFactory $display): array => [$aligned($display->section([$display->image(null, 'Acme'), $display->text('Acme')]))])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect(classesOf((string) $this->get('/layout/any')->assertOk()->getContent(), 'trama-grid'))->toBe([
        'trama-grid trama-grid-base trama-align-right trama-medium-align-center',
        'fi-section-content trama-section-content trama-grid trama-grid-base trama-align-right trama-medium-align-center',
    ]);
});

it('writes no class of a horizontal alignment on a grid that says none', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->grid([$block->text('Acme')])->columns(2)]);

    expect(classesOf((string) $this->get('/layout/any')->assertOk()->getContent(), 'trama-grid'))->toBe(['trama-grid trama-grid-base']);
});

it('refuses in a cell a row or a stack with nothing in it, with what is not a piece, or with a new line', function (Closure $pieces, string $message): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->raw('name', $pieces)], [['id' => '1', 'name' => 'Ada Lovelace']]))
        ->toThrow(LogicException::class, $message);
})->with([
    'nothing' => [fn (CellFactory $cell): array => [$cell->stack([])], 'A stack of a cell holds nothing.'],
    'a string' => [fn (CellFactory $cell): array => [$cell->row(['Ada'])], 'A row of a cell has, at position 0, a string, which is not a piece.'],
    'a new line' => [fn (CellFactory $cell): array => [$cell->row([$cell->text('A'), $cell->newLine()])], 'A row or a stack has newLine()'],
]);

it('refuses on a page and in a display a row or a stack with nothing in it, or with a new line', function (string $where, Closure $container, string $message): void {
    config()->set('layout-blocks', static fn ($block): array => $where === 'page'
        ? [$container($block)]
        : [$block->display(fn (DisplayFactory $display): array => [$container($display)])->record(CustomerSource::class, '1')->withPage()]);

    expect(fn () => test()->withoutExceptionHandling()->get('/layout/any'))->toThrow($message);
})->with([
    'an empty stack on a page' => ['page', fn ($place) => $place->stack([]), 'has a stack with nothing in it.'],
    'an empty row in a display' => ['display', fn ($place) => $place->row([]), 'has a row with nothing in it.'],
    'a new line on a page' => ['page', fn ($place) => $place->row([$place->text('A'), $place->newLine()]), 'A row or a stack has newLine()'],
    'a new line in a display' => ['display', fn ($place) => $place->stack([$place->newLine()]), 'A row or a stack has newLine()'],
]);

it('gives the vertical alignment of a grid, a section, a display and a table from a screen', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->section([$block->table(CustomerTable::class)->verticalAlignment(VerticalAlignment::Bottom, from: Screen::Large)->withPage()])->title('Customers')
                ->verticalAlignment(VerticalAlignment::Center, from: Screen::Medium),
            $block->display(fn (DisplayFactory $display): array => [$display->text('A')])->record(CustomerSource::class, '1')
                ->verticalAlignment(VerticalAlignment::Bottom)->verticalAlignment(VerticalAlignment::Top, from: Screen::Small)->withPage(),
        ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Center)->verticalAlignment(VerticalAlignment::Top, from: Screen::ExtraLarge),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid')[0])->toStartWith('trama-grid trama-grid-medium trama-vertical-align-center trama-extra-large-vertical-align-top')
        ->and(classesOf($html, 'fi-section'))->toBe(['fi-section fi-section-has-header trama-section trama-medium-vertical-align-center'])
        ->and(classesOf($html, 'trama-display')[0])->toEndWith('trama-vertical-align-bottom trama-small-vertical-align-top')
        ->and(classesOf($html, 'fi-ta')[0])->toBe('fi-ta trama-large-vertical-align-bottom');
});

it('takes the alignment of a table from its block in the page, and keeps none of it in its state', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)->verticalAlignment(VerticalAlignment::Center, from: Screen::Medium)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    preg_match('/wire:snapshot="([^"]+)"/', $html, $found);
    $state = json_decode(html_entity_decode($found[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR)['data'];

    // Drawn as its block says; its state keeps its place in the page, nothing a browser could hand it instead.
    expect($html)->toContain('trama-medium-vertical-align-center')
        ->and($state)->toHaveKey('position')
        ->not->toHaveKey('verticalAlignment');
});
