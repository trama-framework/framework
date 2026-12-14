<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Form\AffixPosition;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\AffixStyle;
use Trama\Screen\Part\HintStyle;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * Containers carry the text of what they hold, which inherits it as CSS
 * does; stretching is a vertical alignment; a grid with no columns() is one
 * column; and the parts of a field and of an empty state are parts, reached
 * through their function.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('gives a row, a stack, a grid and a section the colour, size and weight of the text they hold, by screen', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->stack([$display->text('Inherits')->label('A'), $display->text('Its own')->color(Color::Danger)->label('B')])
            ->color(Color::Muted)->size(Size::Large, from: Screen::Medium)->weight(Weight::Bold),
        $display->row([$display->text('C')])->color(Color::Primary)->wrap(from: Screen::Small),
        $display->section([$display->text('E')])->weight(Weight::Medium),
    ])->render();

    expect($html)->toContain('<div class="trama-container trama-stack trama-medium-display-size-large trama-display-color-muted trama-display-weight-bold">')
        // The text that says nothing inherits; the one that says its colour keeps it.
        ->toMatch('#<dt class="trama-display-label">A</dt>\s*<dd class="trama-display-text">Inherits</dd>#')
        ->toMatch('#<dd class="trama-display-text trama-display-color-danger">Its own</dd>#')
        ->toContain('<div class="trama-container trama-row trama-display-color-primary trama-small-wrap">')
        ->toContain('<div class="fi-section-content trama-section-content trama-grid trama-display-weight-medium">')
        // A grid is of a page.
        ->and(drawnOnAPage([(new BlockFactory)->grid([(new BlockFactory)->text('D')])->size(Size::Small)]))->toContain('<div class="trama-grid trama-display-size-small">');
});

it('stretches through the vertical alignment of every component that has one, from a screen', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->section([$block->table(CustomerTable::class)])->verticalAlignment(VerticalAlignment::Stretch),
            $block->display(fn (DisplayFactory $display): array => [$display->text('A')])->record(CustomerSource::class, '1')->verticalAlignment(VerticalAlignment::Stretch, from: Screen::Large)->withPage(),
        ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(classesOf($html, 'trama-grid')[0])->toBe('trama-grid trama-grid-medium trama-vertical-align-stretch')
        ->and(classesOf($html, 'fi-section')[0])->toContain('trama-vertical-align-stretch')
        ->and(classesOf($html, 'trama-display')[0])->toEndWith('trama-large-vertical-align-stretch');
});

it('draws a grid with no columns as one column, as CSS: no class and no style of columns', function (): void {
    $block = new BlockFactory;

    expect(drawnOnAPage([$block->grid([$block->text('A'), $block->text('B')])]))
        ->toContain('<div class="trama-grid">')->not->toContain('style=');
});

it('draws the affixes of a field as one part each, text or icon, with their colour and size, two calls for two', function (): void {
    $field = (new FieldFactory)->text('price')
        ->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('R$')->color(Color::Muted))
        ->affix(AffixPosition::Suffix, fn (AffixStyle $affix) => $affix->icon(Icon::Envelope)->size(Size::Small, from: Screen::Medium));

    $html = app(FieldRenderer::class)->render($field, '', [], 'formData.price')->render();

    expect($html)->toContain('<span class="trama-display-color-muted">R$</span>')
        ->toMatch('#<span class="trama-medium-display-size-small"><span class="trama-affix-icon" aria-hidden="true"><svg#')
        ->and(fn () => app(FieldRenderer::class)->render((new FieldFactory)->checkbox('terms')->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('x')), null, [], 'formData.terms'))
        ->toThrow(LogicException::class, 'has affix(), which a checkbox does not draw');
});

it('draws the hint of a field with the classes its style gives its text, for the tooltip', function (): void {
    $html = app(FieldRenderer::class)->render((new FieldFactory)->text('slug')->hint('It goes in the address.', fn (HintStyle $hint) => $hint->weight(Weight::Bold)), '', [], 'formData.slug')->render();

    expect($html)->toMatch('#data-trama-tooltip="It goes in the address."\s+data-trama-tooltip-class="trama-display-weight-bold"#');
});

it('builds an empty state from the Title part: its icon, description and text classes through its function', function (): void {
    $state = (new EmptyStateFactory)->title('No plan', fn (TitleStyle $title) => $title->icon(Icon::CreditCard)->description('Choose one.')->color(Color::Danger));
    $data = EmptyStateViewData::of($state);

    expect($data->title)->toBe('No plan')
        ->and($data->description)->toBe('Choose one.')
        ->and($data->icon?->toHtml())->toContain('<svg')
        ->and($data->titleClasses)->toBe('trama-display-color-danger');
});

it('has no label on a row, a stack or a grid: they are structure, and a label belongs to the piece it names', function (): void {
    $display = new DisplayFactory;

    expect(method_exists($display->row([]), 'label'))->toBeFalse()
        ->and(method_exists($display->stack([]), 'label'))->toBeFalse()
        ->and(method_exists((new BlockFactory)->grid([]), 'label'))->toBeFalse();
});
