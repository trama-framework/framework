<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\IconStyle;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Weight;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * The auxiliary parts: a label, a title, an icon in the fixed place a
 * component has for it. Each is one method, with an optional function that
 * receives its style; none shows unless it is written.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('draws no label for a piece with none, and its label above it, with the classes its style says', function (): void {
    $display = new DisplayFactory;

    expect($display->text('12')->draw())->toBe('12')
        ->and($display->text('12')->label('Open', fn (LabelStyle $label) => $label->size(Size::Small)->color(Color::Primary)->weight(Weight::Bold)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium))->draw())
        ->toMatch('#<div class="trama-display-value">\s*<dt class="trama-display-label trama-display-size-small trama-display-color-primary trama-display-weight-bold trama-medium-align-center">Open</dt>\s*<dd class="trama-display-text">12</dd>#');
});

it('draws a hidden label for a screen reader alone, and the icon of a label before its text', function (): void {
    $display = new DisplayFactory;

    expect($display->text('12')->label('Open', fn (LabelStyle $label) => $label->hide())->draw())->toContain('<dt class="trama-display-label fi-sr-only">Open</dt>')
        ->and($display->text('12')->label('Open', fn (LabelStyle $label) => $label->icon(Icon::Star, fn (IconStyle $icon) => $icon->color(Color::Warning)))->draw())
        ->toMatch('#<dt class="trama-display-label"><span class="trama-display-color-warning"><svg[^>]*trama-label-icon[^>]*>.*</svg></span>Open</dt>#s');
});

it('refuses a function of a style that does not answer the style it received', function (): void {
    expect(fn () => (new DisplayFactory)->text('12')->label('Open', fn (LabelStyle $label) => 'below'))
        ->toThrow(LogicException::class, 'The function of label() answered a string. It receives the LabelStyle and answers it, changed: fn (LabelStyle $style) => $style->...().');
});

it('answers a copy from every option of a piece and of its style: what was written before stays as it was', function (): void {
    $display = new DisplayFactory;
    $text = $display->text('12');
    $style = new LabelStyle;

    $text->label('Open');
    $style->below();

    expect($text->labelPart())->toBeNull()
        ->and($style->isBelow())->toBeFalse();
});

it('draws the label of the head of a column with its style: hidden, with an icon, aligned; and refuses below() there', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([
        $column->text('name')->label('Name', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right)),
        $column->text('email')->label('Email', fn (LabelStyle $label) => $label->hide()),
        $column->text('city')->label('City', fn (LabelStyle $label) => $label->icon(Icon::MapPin)),
    ], [['id' => '1', 'name' => 'Ada', 'email' => 'ada@example.com', 'city' => 'London']]);

    expect($html)->toMatch('#<th scope="col"\s+class="fi-ta-header-cell trama-align-right">\s*Name#')
        ->toMatch('#<th scope="col"\s+class="fi-ta-header-cell">\s*<span class="fi-sr-only">Email</span>#')
        ->toMatch('#<svg[^>]*trama-label-icon[^>]*>.*?</svg>City#s')
        ->and(fn () => aTableOf([$column->text('name')->label('Name', fn (LabelStyle $label) => $label->below())], [['id' => '1', 'name' => 'Ada']]))
        ->toThrow(LogicException::class, 'The label [Name] of the column [name] is written below().');
});

it('draws the label of a field with its style: hidden, read by a screen reader alone, with an icon', function (): void {
    $field = (new FieldFactory)->text('company');

    expect(app(FieldRenderer::class)->render($field->label('Company', fn (LabelStyle $label) => $label->hide()->icon(Icon::BuildingOffice2)), null, [], 'formData.company')->render())
        ->toMatch('#<span class="fi-fo-field-label-content">\s*<span class="fi-sr-only"><svg[^>]*trama-label-icon[^>]*>.*?</svg>Company</span>#s');
});

it('draws a section with no head when it has no title, and its title with an icon and a description when written', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->table(CustomerTable::class)]),
        $block->section([$block->text('Ada')])->title('Customer', fn (TitleStyle $title) => $title->icon(Icon::Users)->description('Who signed in')),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('<section class="fi-section trama-section">')
        ->toMatch('#<section class="fi-section fi-section-has-header trama-section">.*?<header class="fi-section-header">.*?<div class="trama-title">\s*<svg[^>]*trama-title-icon[^>]*>.*?</svg>\s*<div class="trama-title-text">\s*<h2 class="fi-section-header-heading">Customer</h2>.*?<p class="trama-title-description">Who signed in</p>#s')
        ->and(substr_count($html, 'fi-section-header-heading'))->toBe(1);
});

it('draws the title of a table with its icon and its description, in its skeleton and once it loaded', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class)->title('Customers', fn (TitleStyle $title) => $title->icon(Icon::Users)->description('Everyone who bought')),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    foreach ([$html, $loaded] as $drawn) {
        expect($drawn)->toMatch('#<div class="fi-ta-header">.*?trama-title-icon.*?<h2 class="fi-ta-header-heading">Customers</h2>.*?<p class="trama-title-description">Everyone who bought</p>#s');
    }
});

it('draws a section and a grid in a cell, as a page draws them, their pieces in them', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf([$column->raw('name', fn (CellFactory $cell, array $row): array => [
        $cell->section([$cell->text($row['name'])])->title('Who'),
    ])], [['id' => '1', 'name' => 'Ada Lovelace']]);

    expect($html)->toMatch('#<section class="fi-section fi-section-has-header trama-section">.*?<h2 class="fi-section-header-heading">Who</h2>.*?Ada Lovelace#s');
});
