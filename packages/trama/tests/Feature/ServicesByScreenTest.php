<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\IconStyle;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * Every option of how something looks is a service, written once, and takes
 * from: Screen: what a component can have, it has, the same way as every
 * other component that has it.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('draws the colour, the weight and the lines of a text on every screen and from a screen', function (): void {
    $cell = new CellFactory;

    expect($cell->text('Ada')->color(Color::Muted)->color(Color::Danger, from: Screen::Medium)->weight(Weight::Bold, from: Screen::Large)->draw())
        ->toBe('<span class="trama-display-color-muted trama-medium-display-color-danger trama-large-display-weight-bold">Ada</span>')
        ->and($cell->text('A long note')->lineClamp(3)->lineClamp(1, from: Screen::Medium)->draw())
        ->toBe('<span class="trama-line-clamp trama-medium-line-clamp" style="--trama-line-clamp: 3; --trama-line-clamp-medium: 1" title="A long note">A long note</span>');
});

it('hides a label and places it below from a screen', function (): void {
    $display = new DisplayFactory;

    $html = $display->text('12')->label('Open', fn (LabelStyle $label) => $label->hide(from: Screen::Medium)->below(from: Screen::Large)->color(Color::Primary, from: Screen::Small))->draw();

    expect($html)->toMatch('#<dl class="trama-display-value trama-large-label-below">\s*<dt class="trama-display-label trama-small-display-color-primary trama-medium-hidden">Open</dt>#');
});

it('sizes an icon on the scale of the panel, by screen, and its style the same way', function (): void {
    $cell = new CellFactory;

    expect($cell->icon(Icon::Star)->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Medium)->color(Color::Warning)->draw())
        ->toStartWith('<span class="trama-display-color-warning trama-icon-size-large trama-medium-icon-size-extra-large"><svg class="fi-icon fi-size-lg')
        ->and($cell->badge('Merged', Color::Info)->icon(Icon::Check, fn (IconStyle $icon) => $icon->size(Size::Medium))->draw())
        ->toContain('<span class="trama-icon-size-medium"><svg class="fi-icon fi-size-md');
});

it('sizes a badge, a swatch and a map, and colours a badge by screen', function (): void {
    $cell = new CellFactory;

    expect($cell->badge('Open', Color::Success)->color(Color::Danger, from: Screen::Medium)->size(Size::Large)->draw())
        ->toBe('<span class="trama-display-size-large"><span class="trama-badge trama-badge-success trama-medium-badge-danger trama-piece-badge" title="Open">Open</span></span>')
        ->and($cell->swatch('d73a4a')->size(Size::Small)->draw())->toStartWith('<span class="trama-display-size-small"><span class="trama-swatch"')
        ->and($cell->keyValues(['plan' => 'team'])->size(Size::Large, from: Screen::Medium)->draw())->toStartWith('<div class="trama-sized trama-medium-display-size-large"><dl class="trama-key-values">');
});

it('gives a title the size, the colour, the weight and the alignment of a text, by screen', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->text('Ada')])->title('Customer', fn (TitleStyle $title) => $title->size(Size::Large)->color(Color::Primary, from: Screen::Medium)->weight(Weight::Bold)->horizontalAlignment(HorizontalAlignment::Center)),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toContain('<h2 class="fi-section-header-heading trama-display-size-large trama-medium-display-color-primary trama-display-weight-bold trama-align-center">Customer</h2>');
});

it('gives a grid, a section and a display the gap of every container, and a grid its stretch from a screen', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->section([$block->table(CustomerTable::class)])->gap(Size::Small),
            $block->display(fn (DisplayFactory $display): array => [$display->text('A')])->record(CustomerSource::class, '1')->gap(Size::ExtraLarge, from: Screen::Medium)->withPage(),
        ])->columns(2, from: Screen::Medium)->gap(Size::Large)->verticalAlignment(VerticalAlignment::Stretch, from: Screen::Large),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid')[0])->toBe('trama-grid trama-grid-medium trama-large-vertical-align-stretch trama-gap-large')
        ->and(classesOf($html, 'trama-section-content'))->toBe(['fi-section-content trama-section-content trama-grid trama-gap-small'])
        ->and(classesOf($html, 'trama-display-content'))->toBe(['trama-display-content trama-medium-gap-extra-large']);
});

it('wraps and colours the cells of a column from a screen, and draws a badge column with the badge piece and its icon', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('note')->wrap(from: Screen::Medium)->color(Color::Muted),
        $column->badge('state')->color(Color::Success)->icon(Icon::Check),
    ], [['id' => '1', 'note' => 'A long note', 'state' => 'Open']]);

    expect($html)->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-medium-wrap trama-display-color-muted">A long note</div>')
        ->toMatch('#<span class="trama-badge trama-badge-success trama-piece-badge" title="Open"><svg[^>]*trama-badge-icon[^>]*>.*?</svg>Open</span>#s');
});

it('refuses in a cell a section whose columns make no sense, as on a page', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->raw('name', fn (CellFactory $cell): array => [$cell->section([$cell->text('A')->span(4)])->columns(2)])], [['id' => '1', 'name' => 'Ada']]))
        ->toThrow('A cell has a piece of a section that takes 4 columns, and the section has at most 2.');
});
