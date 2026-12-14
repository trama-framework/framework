<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Record\RequestRecord;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayContent;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * A display only brings its record: it draws no frame, arranges nothing and
 * has no grid. A section is the box and has the columns, a row and a stack
 * go straight in it, nested at any depth. The display is still one block:
 * one call for its record, one skeleton, and it fails as a whole. Against
 * the demo API: customer 1 is Ada Lovelace.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** A customer as a record page writes it: a row straight in the display, then two sections, the first with columns. */
function cardsOfACustomer(bool $withPage = true): Closure
{
    return static function ($block) use ($withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->row([
                $display->avatar(null, $customer->name ?? ''),
                $display->stack([$display->text($customer?->billingAddress->city)]),
            ]),
            $display->section([
                $display->text($customer?->name)->size(Size::Large)->span(2, from: Screen::Small)->label('Name'),
                $display->text($customer?->id)->label('Id'),
            ])->columns(3, from: Screen::Small)->title('Customer'),
            $display->section([
                $display->text($customer?->email)->label('Email'),
            ])->title('Contact'),
        ])->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    };
}

/** What a display renders from the pieces a function writes, with no page around it. */
function aDisplayOf(Closure $content, bool $skeleton = false): string
{
    $pieces = app(DisplayContent::class)->of($content(new DisplayFactory), 'AcmePage');

    return $skeleton ? app(DisplayRenderer::class)->skeleton($pieces, 'Loading')->render() : app(DisplayRenderer::class)->render($pieces)->render();
}

it('draws no frame around a display with no section, and its values one under the other, each in a place of its own', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [
        $display->text('Ada')->label('Name'),
        $display->text('1')->label('Id'),
        $display->text('ada@example.com')->label('Email'),
    ]);

    // The display is its two elements and nothing else: no section, no grid, no box of the values together.
    expect($html)->toMatch('#^<div class="trama-display"\s*>\s*<div class="trama-display-content">\s*<dl class="trama-display-value">.*</dl>\s*<dl class="trama-display-value">.*</dl>\s*<dl class="trama-display-value">.*</dl>\s*</div>\s*</div>\s*$#s')
        ->not->toMatch('#fi-section|trama-grid|trama-display-values|trama-display-unframed#')
        ->and(array_keys(valuesDrawn($html)))->toBe(['Name', 'Id', 'Email']);

    $css = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    // The stylesheet gives a display no box, and its content one column: what it holds stands one under the other.
    preg_match_all('#(?<![\w-])\.trama-display\s*\{([^}]*)\}#', $css, $box);
    preg_match_all('#(?<![\w-])\.trama-display-content\s*\{([^}]*)\}#', $css, $content);

    expect(implode(' ', $box[1]))->not->toMatch('#background|box-shadow|outline|padding|border#')
        ->and(implode(' ', $content[1]))->toContain('display:grid')->toContain('grid-template-columns:minmax(0,1fr)')
        ->and($css)->not->toMatch('#trama-display-values|trama-display-unframed#');
});

it('ties a label and its value as a term and its description, each value a list of its own, whatever holds it', function (Closure $content): void {
    $html = aDisplayOf($content);

    expect($html)->toMatch('#<dl class="trama-display-value">\s*<dt class="trama-display-label">Name</dt>\s*<dd class="trama-display-text">Ada</dd>\s*</dl>#')
        ->and(substr_count($html, '<dl '))->toBe(substr_count($html, '<dt '))
        ->and(substr_count($html, '<dt '))->toBe(substr_count($html, '<dd '));
})->with([
    'straight in the display' => [fn (DisplayFactory $display): array => [$display->text('Ada')->label('Name'), $display->text('1')->label('Id')]],
    'in a section' => [fn (DisplayFactory $display): array => [$display->section([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])]],
    'in a section with columns' => [fn (DisplayFactory $display): array => [$display->section([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])->columns(2)]],
    'in a row' => [fn (DisplayFactory $display): array => [$display->row([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])]],
    'in a stack' => [fn (DisplayFactory $display): array => [$display->stack([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])]],
]);

it('draws a section with columns in a display as a grid in a box: its columns, and the span and the start of its items, on every screen and from a screen', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [
        $display->section([
            $display->text('Ada')->span(2, from: Screen::Medium)->label('Name'),
            $display->text('1')->start(2)->label('Id'),
            $display->text('ada@example.com')->spanFull()->label('Email'),
        ])->columns(2)->columns(4, from: Screen::Medium)->title('Customer'),
    ]);

    expect($html)->toMatch('#<section class="fi-section fi-section-has-header trama-section">.*<h2 class="fi-section-header-heading">Customer</h2>.*<div class="fi-section-content-ctn">\s*<div class="fi-section-content trama-section-content trama-grid trama-grid-base trama-grid-medium" style="--trama-grid-base: 2; --trama-grid-medium: 4">\s*<div class="trama-grid-item trama-span-medium" style="--trama-span-medium: 2">\s*<dl#s')
        ->toMatch('#<div class="trama-grid-item trama-start-base" style="--trama-start-base: 2">\s*<dl#')
        ->toMatch('#<div class="trama-grid-item trama-grid-full">\s*<dl#')
        ->and(array_keys(valuesDrawn($html)))->toBe(['Name', 'Id', 'Email']);
});

it('draws a section that says no columns as one column: no class and no style of columns, each item in a cell', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [$display->section([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])]);

    expect($html)->toMatch('#<div class="fi-section-content trama-section-content trama-grid">\s*<div class="trama-grid-item">\s*<dl.*</dl>\s*</div>\s*<div class="trama-grid-item">\s*<dl#s')
        ->not->toContain('style=');
});

it('draws a row and a stack straight in a display, with no section and no box around them', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [
        $display->row([$display->avatar(null, 'Ada Lovelace'), $display->text('Ada Lovelace')])->wrap(),
        $display->stack([$display->text('Lisbon'), $display->text('Portugal')]),
    ]);

    expect($html)->toMatch('#<div class="trama-display-content">\s*<div class="trama-container trama-row trama-wrap">.*Ada Lovelace.*</div>\s*<div class="trama-container trama-stack">.*Lisbon.*Portugal.*</div>\s*</div>\s*</div>\s*$#s')
        ->not->toMatch('#fi-section|trama-grid#');
});

it('draws a row and a stack inside a section of a display, each an item of the section', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [
        $display->section([
            $display->text('#1042')->label('Number'),
            $display->row([$display->badge('Paid'), $display->badge('Web')])->wrap()->span(2),
        ])->columns(3),
    ]);

    expect($html)->toMatch('#<div class="trama-grid-item trama-span-base" style="--trama-span-base: 2">\s*<div class="trama-container trama-row trama-wrap">.*Paid.*Web#s');
});

it('lays a display out with a row and sections, with the views of a page', function (): void {
    config()->set('layout-blocks', cardsOfACustomer());

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toMatch('#class="trama-display"\s*>.*trama-container trama-row.*Lisbon.*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-grid-small: 3.*--trama-span-small: 2.*Ada Lovelace.*<h2 class="fi-section-header-heading">Contact</h2>.*ada.lovelace@example.com#s')
        ->and(valuesDrawn($html))->toBe([
            'Name' => ['trama-display-size-large', 'Ada Lovelace'],
            'Id' => ['', '1'],
            'Email' => ['', 'ada.lovelace@example.com'],
        ])
        ->and(substr_count($html, '<dl class="trama-display-value">'))->toBe(3)
        ->and(substr_count($html, 'trama-display-block'))->toBeGreaterThan(0);
});

it('is still one block: one call for its record, however its values are laid out', function (): void {
    config()->set('layout-blocks', cardsOfACustomer());
    config()->set('footers', []);

    $paths = pathsAskedFromHere();
    $this->get('/layout/any')->assertOk();

    /** @var list<RequestRecord> $records */
    $records = config('footers');

    expect($paths->getArrayCopy())->toBe(['/customers/1'])
        ->and(array_map(static fn ($run): string => $run->block, $records[0]->blocks))->toBe([ConfiguredLayoutPage::class.'::display(0)']);
});

it('draws the skeleton of a display laid out as it will be: its row, its sections with their titles and their columns, a grey bar for each text, and asks nothing', function (): void {
    config()->set('layout-blocks', cardsOfACustomer(withPage: false));

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe([])
        ->and($html)->toMatch('#class="trama-display trama-skeleton"\s+aria-busy="true"#')
        ->toMatch('#trama-container trama-row.*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-grid-small: 3.*<h2 class="fi-section-header-heading">Contact</h2>#s')
        ->not->toContain('Ada Lovelace')
        // The city in the row, and the three values under their labels.
        ->and(substr_count($html, '<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>'))->toBe(4);

    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    expect(array_keys(valuesDrawn($loaded)))->toBe(['Name', 'Id', 'Email'])
        ->and($loaded)->toContain('<h2 class="fi-section-header-heading">Customer</h2>', '<h2 class="fi-section-header-heading">Contact</h2>');
});

it('draws the skeleton of a display with no section with no frame either, a grey bar under each label', function (): void {
    $html = aDisplayOf(fn (DisplayFactory $display): array => [$display->text(null)->label('Name'), $display->text(null)->label('Id')], skeleton: true);

    expect($html)->toMatch('#^<div class="trama-display trama-skeleton"\s+aria-busy="true"\s*>#')
        ->not->toContain('fi-section')
        ->and(preg_match_all('#<dd class="trama-display-text[^"]*"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></dd>#', $html))->toBe(2);
});

it('draws a display in a section of a page as one box, the one of the section', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1')->withPage(),
        ])->title('Customer'),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    // One section in the page, and the display in it draws none; no rule gives a display a box, in a section or out of one.
    expect(substr_count($html, '<section '))->toBe(1)
        ->and($html)->toMatch('#<section class="fi-section fi-section-has-header trama-section">.*class="trama-display"\s*>.*Ada Lovelace#s')
        ->and(preg_match_all('#[^{}]*\.trama-display(?![\w-])[^{}]*\{[^}]*(background|box-shadow|outline|border-radius|padding)[^}]*\}#', $css))->toBe(0);
});

it('has no grid in the factory of a display and of a cell, and one in the factory of a page', function (): void {
    expect(method_exists(DisplayFactory::class, 'grid'))->toBeFalse()
        ->and(method_exists(CellFactory::class, 'grid'))->toBeFalse()
        ->and(method_exists(BlockFactory::class, 'grid'))->toBeTrue()
        ->and(fn () => (new DisplayFactory)->grid([]))->toThrow(Error::class, 'Call to undefined method Trama\Screen\Display\DisplayFactory::grid()');
});

it('refuses a grid in a display, at any depth, naming the page and saying what to write, before it asks anything', function (Closure $inside): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1'),
    ]);

    $paths = pathsAskedFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class.'] has a grid. A display has no grid: it arranges nothing by itself. For columns, write $display->section([...])->columns(3), which draws the box too; for items side by side with no box, $display->row([...]).')
        ->and($paths->getArrayCopy())->toBe([]);
})->with([
    'straight in the display' => [fn ($block, $display): array => [$block->grid([$display->text('Ada')])->columns(2)]],
    'in a section' => [fn ($block, $display): array => [$display->section([$block->grid([$display->text('Ada')])])]],
    'in a row in a stack' => [fn ($block, $display): array => [$display->stack([$display->row([$block->grid([$display->text('Ada')])])])]],
]);

it('refuses a block inside the function of a display, at any depth, naming the page, before it asks anything', function (Closure $inside, string $kind, bool $withPage): void {
    config()->set('layout-blocks', static function ($block) use ($inside, $withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    });

    $paths = pathsAskedFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class."] holds a {$kind}. Inside a display, sections, rows and stacks hold the pieces of the display, and no block: place the {$kind} on the page, beside the display.")
        // Refused while the record is still to be read, or before it is read: a display that comes with its page reads it first.
        ->and($paths->getArrayCopy())->toBe($withPage ? ['/customers/1'] : []);
})->with([
    'a table among the values' => [fn ($block, $display): array => [$display->text('Ada')->label('Name'), $block->table(CustomerTable::class)], 'table'],
    'a table in a section in a row' => [fn ($block, $display): array => [$display->row([$block->section([$block->table(CustomerTable::class)])->title('Deep'), $display->text('Ada')->label('Name')])], 'table'],
    'a display in a section' => [fn ($block, $display): array => [$block->section([$block->display(fn (DisplayFactory $inner): array => [])])->title('Nested')], 'display'],
])->with(['loads apart' => [false], 'comes with its page' => [true]]);

it('refuses flush() on a section inside a display: its pieces have no frame to take off', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->section([$display->text($customer?->name)->label('Name')])->title('Customer')->flush(),
        ])->record(CustomerSource::class, '1'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class.'] has a section written flush(). flush() takes the frame off the blocks a section holds; inside a display a section holds pieces, which have none: remove flush().');
});

it('refuses, inside a display, sections that make no sense, as a grid on a page, saying pieces', function (Closure $inside, string $message): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe(str_replace('{page}', ConfiguredLayoutPage::class, $message));
})->with([
    'a span wider than the section' => [
        fn ($block, $display): array => [$display->section([$display->text('Ada')->span(4)->label('Name'), $display->text('1')->label('Id')])->columns(3, from: Screen::Small)],
        'A display of the page [{page}] has a piece of a section that takes 4 columns, and the section has at most 3. A piece takes from 1 column to the most the section has: write ->span(3) or fewer, or give the section more columns.',
    ],
    'a span in a section that says no columns' => [
        fn ($block, $display): array => [$display->section([$display->text('Ada')->span(2)->label('Name')])],
        'A display of the page [{page}] has a piece of a section that takes 2 columns, and the section has at most 1. A piece takes from 1 column to the most the section has: write ->span(1) or fewer, or give the section more columns.',
    ],
    'a start past the columns' => [
        fn ($block, $display): array => [$display->section([$display->text('Ada')->start(3)->label('Name')])->columns(2)],
        'A display of the page [{page}] has a piece of a section that begins at the column 3, and the section has at most 2. A piece begins at a column from 1 to the most the section has.',
    ],
    'no column at all' => [
        fn ($block, $display): array => [$display->section([$display->text('Ada')->label('Name')])->columns(0)],
        'A display of the page [{page}] has a section of 0 columns. A section has at least one column: ->columns(3, from: Screen::Medium).',
    ],
    'a section with nothing' => [
        fn ($block, $display): array => [$block->section([])->title('Empty')],
        'A display of the page [{page}] has a section with nothing in it. A section holds at least one piece: $display->section([$display->text(...)]).',
    ],
]);

it('says in the debug panel of a page whose blocks all load apart that they have entries of their own, not that it has none', function (int $count, string $said): void {
    config()->set('layout-blocks', static fn ($block): array => array_fill(0, $count, $block->table(CustomerTable::class)));
    config()->set('footers', []);

    $this->get('/layout/any')->assertOk();

    /** @var list<RequestRecord> $records */
    $records = config('footers');

    expect($records[0]->blocksApart)->toBe($count)
        ->and(drawnForTheRecord($records[0]))->toContain($said)->not->toContain('This page has no block.');
})->with([
    'one block' => [1, 'The block of this page loads apart, when it is seen: it has an entry of its own, an update of the block.'],
    'two blocks' => [2, 'The 2 blocks of this page load apart, when they are seen: each has an entry of its own, an update of the block.'],
]);
