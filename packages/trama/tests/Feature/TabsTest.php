<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\Tab;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Table\CellFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * Tabs: one container, on a page with blocks, in a display and in a cell
 * with pieces, and in a form with fields. What is drawn here, the first tab
 * open and the roles of the pattern of tabs of the web; the keys, and a block
 * that loads when its tab is opened, in the browser tests. Against the demo
 * API: customer 1 is Ada Lovelace.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

afterEach(function (): void {
    Http::swap(new Factory);
    DemoApi::reset();
});

/** The message of the refusal a closure meets, through the view that was drawing when it was met. */
function tabsRefusalOf(Closure $build): ?string
{
    try {
        $build();
    } catch (Throwable $thrown) {
        while ($thrown->getPrevious() !== null && ! $thrown instanceof LogicException) {
            $thrown = $thrown->getPrevious();
        }

        return $thrown->getMessage();
    }

    return null;
}

/** The page of the layout panel with these blocks, as it opens. */
function aPageWithTabs(Closure $blocks): string
{
    config()->set('layout-blocks', $blocks);

    return (string) test()->get('/layout/any')->assertOk()->getContent();
}

/**
 * Each tab as the page draws it: its id, the panel it controls, whether it is
 * chosen and whether it is a stop of the key Tab.
 *
 * @return list<array{id: string, controls: string, selected: string, tabindex: string, label: string}>
 */
function tabsOf(string $html): array
{
    preg_match_all('#<button\s+type="button"\s+role="tab"\s+id="([^"]+)"\s+aria-controls="([^"]+)"\s+aria-selected="(true|false)"\s+tabindex="(-?\d)".*?<span class="fi-tabs-item-label">(.*?)</span>#s', $html, $found, PREG_SET_ORDER);

    return array_map(static fn (array $tab): array => ['id' => $tab[1], 'controls' => $tab[2], 'selected' => $tab[3], 'tabindex' => $tab[4], 'label' => $tab[5]], $found);
}

/**
 * Each panel as the page draws it: its id, the tab that names it, and
 * whether it is hidden.
 *
 * @return list<array{id: string, labelledBy: string, hidden: bool}>
 */
function tabPanelsOf(string $html): array
{
    preg_match_all('#<div\s+class="trama-tabs-panel"\s+role="tabpanel"\s+id="([^"]+)"\s+aria-labelledby="([^"]+)"\s+tabindex="0"\s+(hidden\s+)?x-bind:hidden#s', $html, $found, PREG_SET_ORDER);

    return array_map(static fn (array $panel): array => ['id' => $panel[1], 'labelledBy' => $panel[2], 'hidden' => ($panel[3] ?? '') !== ''], $found);
}

it('draws tabs on a page with the first open, each tab controlling its panel, as the pattern of tabs of the web', function (): void {
    $html = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->tabs([
            $block->tab('Customers', [$block->table(CustomerTable::class)]),
            $block->tab('Events', [$block->text('What happened'), $block->table(EventTable::class)]),
        ]),
    ]);

    $tabs = tabsOf($html);
    $panels = tabPanelsOf($html);

    expect($html)->toContain('role="tablist"')
        ->and(array_column($tabs, 'label'))->toBe(['Customers', 'Events'])
        ->and(array_column($tabs, 'selected'))->toBe(['true', 'false'])
        // One stop of the key Tab: the tab chosen.
        ->and(array_column($tabs, 'tabindex'))->toBe(['0', '-1'])
        ->and(array_column($panels, 'hidden'))->toBe([false, true])
        ->and($tabs[0]['controls'])->toBe($panels[0]['id'])
        ->and($tabs[1]['controls'])->toBe($panels[1]['id'])
        ->and($panels[0]['labelledBy'])->toBe($tabs[0]['id'])
        ->and($panels[1]['labelledBy'])->toBe($tabs[1]['id'])
        ->and($html)->toContain('x-data="tramaTabs(0)"');
});

it('gives the tabs of a page an id of their own, so two tabs of one page never share one', function (): void {
    $html = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->tabs([$block->tab('One', [$block->text('First')])]),
        $block->tabs([$block->tab('One', [$block->text('First')])]),
    ]);

    $ids = array_column(tabsOf($html), 'id');

    expect($ids)->toHaveCount(2)
        ->and($ids[0])->not->toBe($ids[1]);
});

it('mounts a block in a closed tab as every block that loads when it is seen, and asks the API nothing for it', function (): void {
    Http::fake(['*/nothing-is-faked' => Http::response()]);

    $html = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->tabs([
            $block->tab('Name', [$block->text('Nothing to load here')]),
            $block->tab('Customers', [$block->table(CustomerTable::class)]),
            $block->tab('Card', [
                $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1'),
            ]),
        ]),
    ]);

    // Both blocks are skeletons that load when seen; nothing was asked of the API while the page opened.
    expect(lazyBlocksOf($html))->toHaveCount(2)
        ->and(Http::recorded()->all())->toBe([])
        ->and($html)->not->toContain('Ada Lovelace');
});

it('counts the blocks inside tabs among the blocks of the page, in the order written', function (): void {
    $html = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->tabs([
            $block->tab('Customers', [$block->table(CustomerTable::class)->withPage()]),
            $block->tab('Events', [$block->table(EventTable::class)->withPage()]),
        ]),
    ]);

    expect($html)->toContain('Ada Lovelace')
        ->and(strpos($html, 'Ada Lovelace'))->toBeLessThan(strpos($html, 'id="'.tabPanelsOf($html)[1]['id'].'"'));
});

it('draws tabs in a display with its pieces, and in its skeleton', function (): void {
    $html = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->tabs([
                $display->tab('Summary', [$display->text($customer?->name)->label('Name')]),
                $display->tab('Contact', [$display->text($customer?->email)->label('Email')]),
            ]),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect(array_column(tabsOf($html), 'label'))->toBe(['Summary', 'Contact'])
        ->and($html)->toContain('Ada Lovelace', 'ada.lovelace@example.com');

    $skeleton = aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->tabs([$display->tab('Summary', [$display->text($customer?->name)->label('Name')])]),
        ])->record(CustomerSource::class, '1'),
    ]);

    expect(array_column(tabsOf($skeleton), 'label'))->toBe(['Summary'])
        ->and($skeleton)->toContain('trama-skeleton-bar');
});

it('draws tabs in a cell, with its pieces', function (): void {
    $cell = new CellFactory;
    $html = $cell->tabs([$cell->tab('Code', [$cell->code('make check')]), $cell->tab('Text', [$cell->text('Plain')])])->draw();

    expect(array_column(tabsOf($html), 'label'))->toBe(['Code', 'Text'])
        ->and(array_column(tabPanelsOf($html), 'hidden'))->toBe([false, true])
        ->and($html)->toContain('make check', 'Plain');
});

it('escapes the label of a tab', function (): void {
    $cell = new CellFactory;

    expect($cell->tabs([$cell->tab('<b>Bold</b>', [$cell->text('x')])])->draw())->toContain('&lt;b&gt;Bold&lt;/b&gt;')->not->toContain('<b>Bold</b>');
});

it('refuses tabs that make no sense, on a page, in a display and in a cell', function (Closure $build, string $message): void {
    test()->withoutExceptionHandling();

    expect(tabsRefusalOf($build))->toBe($message);
})->with([
    'tabs with no tab' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [$block->tabs([])]), "The page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has tabs with no tab. Tabs hold at least one: \$block->tabs([\$block->tab('Summary', [...])])."],
    'tabs holding a block' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [$block->tabs([$block->text('Loose')])]), "The page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has tabs that hold, at position 0, a Trama\\Screen\\Piece\\TextPiece, which is not a tab. Tabs hold tabs only, each with its label and what it holds: \$block->tabs([\$block->tab('Summary', [...])])."],
    'a tab with nothing' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [$block->tabs([$block->tab('Empty', [])])]), "The page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has the tab [Empty] with nothing in it. A tab holds at least one block or piece: \$block->tab('Empty', [...])."],
    'a tab outside tabs' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [$block->tab('Alone', [$block->text('x')])]), "The page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has the tab [Alone] outside tabs. A tab stands inside tabs: \$block->tabs([\$block->tab('Alone', [...])])."],
    'a tab of a display with nothing' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->tabs([$display->tab('Empty', [])])])->record(CustomerSource::class, '1')->withPage(),
    ]), "A display of the page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has the tab [Empty] with nothing in it. A tab holds at least one piece: \$display->tab('Empty', [...])."],
    'a block in a tab of a display' => [fn () => aPageWithTabs(static fn (BlockFactory $block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->tabs([$display->tab('Table', [$block->table(CustomerTable::class)])])])->record(CustomerSource::class, '1')->withPage(),
    ]), 'A display of the page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] holds a table. Inside a display, sections, rows and stacks hold the pieces of the display, and no block: place the table on the page, beside the display.'],
    'a block in a tab of a cell' => [fn () => new CellFactory()->tabs([new Tab('Card', [new BlockFactory()->table(CustomerTable::class)])])->draw(), 'The tab [Card] of a cell has, at position 0, a Trama\\Screen\\Block\\TableBlock, which is not a piece. In a cell, a tab holds pieces only: write $cell->text(...) for a text.'],
    'a tab with no label' => [fn () => new CellFactory()->tab('  ', []), "A tab has an empty label. Its label is what is pressed to open it: tab('Summary', [...])."],
]);

/** The state of the form of a page, as the browser holds it. */
function theFormIn(string $html): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    foreach ($found[1] as $snapshot) {
        $snapshot = html_entity_decode($snapshot, ENT_QUOTES);

        if (json_decode($snapshot, true)['memo']['name'] === 'trama-form-block') {
            return $snapshot;
        }
    }

    throw new LogicException('The page has no form.');
}

/** A submit of a form, as the browser sends it: what was typed, and the first submit. */
function submittedWith(string $snapshot, array $typed): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => $typed, 'calls' => [['method' => 'submit', 'params' => [0]]]]],
    ], ['X-Livewire' => '1']);
}

/** A page with one form, its fields in two tabs, that starts empty and whose submit does nothing. */
function aFormInTabs(): void
{
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->form(fn (FieldFactory $field): array => [
            $field->text('name')->required(),
            $field->tabs([
                $field->tab('Contact', [$field->text('email')]),
                $field->tab('Address', [$field->textarea('billingAddress.street')->required()]),
            ]),
        ])->actions(fn (ActionFactory $action): array => [$action->submit('Create', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing())]),
    ]);
}

it('draws tabs among the fields of a form, every field of every tab bound to the form', function (): void {
    aFormInTabs();

    $html = (string) test()->get('/layout/any')->assertOk()->getContent();

    expect(array_column(tabsOf($html), 'label'))->toBe(['Contact', 'Address'])
        ->and(array_column(tabPanelsOf($html), 'hidden'))->toBe([false, true])
        ->and($html)->toContain('wire:model="formData.name"', 'wire:model="formData.email"', 'wire:model="formData.billingAddress.street"');
});

it('opens, after a submit that marked a field, the tab that holds the first field marked', function (): void {
    aFormInTabs();

    $html = (string) test()->get('/layout/any')->assertOk()->getContent();
    $answer = submittedWith(theFormIn($html), ['formData.name' => 'Acme', 'formData.email' => 'acme@example.com'])->assertOk();
    $drawn = (string) $answer->json('components.0.effects.html');

    expect($drawn)->toContain('Fill in this field.')
        ->and(array_column(tabsOf($drawn), 'selected'))->toBe(['false', 'true'])
        ->and(array_column(tabPanelsOf($drawn), 'hidden'))->toBe([true, false])
        ->and($drawn)->toContain('x-data="tramaTabs(1)"');
});

it('refuses tabs of a form that make no sense', function (Closure $fields, string $message): void {
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->form($fields)->actions(fn (ActionFactory $action): array => [$action->submit('Create', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing())]),
    ]);

    expect(tabsRefusalOf(fn () => test()->withoutExceptionHandling()->get('/layout/any')))->toStartWith($message);
})->with([
    'a piece in a tab' => [fn (FieldFactory $field): array => [$field->tabs([$field->tab('Contact', [new DisplayFactory()->text('Loose')])])], "A form of the page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] holds in the tab [Contact] a [Trama\\Screen\\Piece\\TextPiece], which is not a field. A form holds the fields its function builds with the field factory, \$field->text('name'), and the tabs that hold them, \$field->tabs([...])."],
    'a tab with no field' => [fn (FieldFactory $field): array => [$field->tabs([$field->tab('Contact', [])])], "A form of the page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has the tab [Contact] with nothing in it. A tab holds at least one field: \$field->tab('Contact', [...])."],
    'two fields of one name in two tabs' => [fn (FieldFactory $field): array => [$field->text('name'), $field->tabs([$field->tab('Again', [$field->text('name')])])], 'A form of the page [Trama\\Tests\\Fixtures\\Layout\\ConfiguredLayoutPage] has two fields named [name].'],
]);
