<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Form\SelectField;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Table\BadgeColumn;
use Trama\Screen\Table\BooleanColumn;
use Trama\Screen\Table\DateColumn;
use Trama\Screen\Table\DateTimeColumn;
use Trama\Screen\Table\NumberColumn;
use Trama\Screen\Table\RawColumn;
use Trama\Screen\Table\RefColumn;
use Trama\Screen\Table\TextColumn;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\FormattedTable;

/*
 * No component has format(): the function of a column is its second
 * argument, and the label of a select whose options a source answers is a
 * property of the model. And a value of a display at the left, in the center
 * or at the right of its room. Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

// The function of a column is its second argument, and no component has format()

it('has no format() in any column nor in a select', function (string $class): void {
    expect(method_exists($class, 'format'))->toBeFalse();
})->with([TextColumn::class, NumberColumn::class, BooleanColumn::class, DateColumn::class, DateTimeColumn::class, RefColumn::class, BadgeColumn::class, RawColumn::class, SelectField::class]);

it('sorts a column with a function by its name and asks the API by it, as before', function (): void {
    config()->set('configured-table', FormattedTable::class);
    $calls = callsFromHere();

    // The page places it with the page: it is drawn at once.
    $loaded = (string) $this->get('/configured/any?sort=name&dir=desc')->assertOk()->getContent();

    expect($loaded)->toMatch('#<div class="fi-ta-text fi-ta-text-item fi-size-sm">[\p{Lu} \'.-]+ of [^<]+</div>#u')
        ->toContain('wire:click="sortBy(&quot;name&quot;)"')
        ->and($calls->getArrayCopy()[1][1])->toMatchArray(['order_by' => 'name', 'order_dir' => 'desc']);
});

// The label of a select over a source is a property of the model

it('reads the label of each option a source answers from the property label names, a computed one too, and keeps the value sent and kept in the address', function (): void {
    config()->set('configured-table', FormattedTable::class);
    $calls = callsFromHere();

    $loaded = (string) $this->get('/configured/any?filter[group]=2')->assertOk()->getContent();

    expect(optionsDrawn($loaded, 'filter-group'))->toBe(['' => 'Any', '1' => '1 · Retail', '2' => '2 · Wholesale', '3' => '3 · Workshop'])
        // The chosen one shows the label of its property in the box; what is sent is its id.
        ->and($loaded)->toContain("selectedLabel: '2 · Wholesale'")
        ->and($calls->getArrayCopy()[1])->toBe(['/customers', ['group' => '2', 'page' => '1', 'page_size' => '5']])
        // The search looks in what the person sees: the labels are the list it searches.
        ->and(str_replace('"', '"', html_entity_decode($loaded, ENT_QUOTES)))->toContain('searchable: true');
});

// horizontalAlignment() of a container: its text, which the text of its items and their labels inherit

it('places a text and its label at the left by default, or in the center or at the right, by the stack that holds it', function (?HorizontalAlignment $alignment, string $class): void {
    $display = new DisplayFactory;
    $stack = $display->stack([$display->text('1,204')->label('Followers')]);

    $html = app(DisplayRenderer::class)->render([$alignment === null ? $stack : $stack->horizontalAlignment($alignment)])->render();

    expect($html)->toContain('<div class="trama-container trama-stack'.$class.'">');
})->with([
    'by default' => [null, ''],
    // Written, the left is its own: it overrides one it would inherit.
    'at the left' => [HorizontalAlignment::Left, ' trama-align-left'],
    'in the center' => [HorizontalAlignment::Center, ' trama-align-center'],
    'at the right' => [HorizontalAlignment::Right, ' trama-align-right'],
]);

it('aligns the text of the items of a grid, as text-align is inherited, and the label of a piece on its own', function (): void {
    $block = new BlockFactory;

    $html = drawnOnAPage([
        $block->grid([$block->text('12')->label('Open', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Medium))])->columns(1, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
    ]);

    expect(classesOf($html, 'trama-grid')[0])->toContain('trama-align-center')
        ->and($html)->toContain('<dt class="trama-display-label trama-medium-align-right">Open</dt>');
});
