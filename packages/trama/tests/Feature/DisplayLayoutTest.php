<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Record\RequestRecord;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * Columns and sections inside a display: the ones of the block factory, which
 * hold values there, nested at any depth. The display is still one block: one
 * call for its record, one skeleton, and it fails as a whole. A display that
 * holds a section draws no frame of its own. Against the demo API: customer 1
 * is Ada Lovelace.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The account and its numbers, as a dashboard writes them: two cards side by side, a grid inside the first. */
function cardsOfACustomer(bool $withPage = true): Closure
{
    return static function ($block) use ($withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->grid([
                $block->section([
                    $display->grid([
                        $display->text($customer?->name)->size(Size::Large)->span(2, from: Screen::Small)->label('Name'),
                        $display->text($customer?->id)->label('Id'),
                    ])->columns(3, from: Screen::Small),
                ])->title('Customer')->span(2, from: Screen::Medium),
                $block->section([
                    $display->text($customer?->email)->label('Email'),
                ])->title('Contact')->span(3, from: Screen::Medium),
            ])->columns(5, from: Screen::Medium),
        ])->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    };
}

it('lays the values of a display out in grids and sections nested in one another, with the views of a page', function (): void {
    config()->set('layout-blocks', cardsOfACustomer());

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toMatch('#class="trama-display trama-display-unframed".*--trama-grid-medium: 5.*--trama-span-medium: 2.*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-grid-small: 3.*Ada Lovelace.*--trama-span-medium: 3.*<h2 class="fi-section-header-heading">Contact</h2>.*ada.lovelace@example.com#s')
        ->and(valuesDrawn($html))->toBe([
            'Name' => ['trama-display-size-large', 'Ada Lovelace'],
            'Id' => ['', '1'],
            'Email' => ['', 'ada.lovelace@example.com'],
        ])
        // In a grid each value is a cell of its own; in a section, values written one after the other are drawn together.
        ->and(substr_count($html, '<dl class="trama-display-values">'))->toBe(3)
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

it('draws the skeleton of a display laid out as it will be: its grids, its sections with their titles, a grey bar for each value, and asks nothing', function (): void {
    config()->set('layout-blocks', cardsOfACustomer(withPage: false));

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe([])
        ->and($html)->toMatch('#class="trama-display trama-skeleton trama-display-unframed"\s+aria-busy="true"#')
        ->toMatch('#--trama-grid-medium: 5.*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-grid-small: 3.*<h2 class="fi-section-header-heading">Contact</h2>#s')
        ->not->toContain('Ada Lovelace')
        ->and(substr_count($html, '<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>'))->toBe(3);

    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    expect(array_keys(valuesDrawn($loaded)))->toBe(['Name', 'Id', 'Email'])
        ->and($loaded)->toContain('<h2 class="fi-section-header-heading">Customer</h2>', '<h2 class="fi-section-header-heading">Contact</h2>');
});

it('draws a frame around a display of values, or of a grid of values, and none around one that holds a section, at any depth', function (Closure $content, bool $framed): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->render($content(new BlockFactory, $display))->render();

    expect(str_contains($html, 'trama-display-unframed'))->toBe(! $framed)
        ->and($html)->toContain('class="trama-display');
})->with([
    'values' => [fn ($block, $display): array => [$display->text('Ada')->label('Name')], true],
    'a grid of values' => [fn ($block, $display): array => [$display->grid([$display->text('Ada')->label('Name'), $display->text('1')->label('Id')])->columns(2, from: Screen::Medium)], true],
    'a section' => [fn ($block, $display): array => [$block->section([$display->text('Ada')->label('Name')])->title('Customer')], false],
    'a section inside a grid' => [fn ($block, $display): array => [$display->grid([$display->text('Ada')->label('Name'), $block->section([$display->text('ada@example.com')->label('Email')])->title('Contact')])->columns(2, from: Screen::Medium)], false],
]);

it('refuses a block inside the function of a display, at any depth, naming the page, before it asks anything', function (Closure $inside, string $kind, bool $withPage): void {
    config()->set('layout-blocks', static function ($block) use ($inside, $withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    });

    $paths = pathsAskedFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class."] holds a {$kind}. Inside a display, grids and sections hold the pieces of the display, and no block: place the {$kind} on the page, beside the display.")
        // Refused while the record is still to be read, or before it is read: a display that comes with its page reads it first.
        ->and($paths->getArrayCopy())->toBe($withPage ? ['/customers/1'] : []);
})->with([
    'a table among the values' => [fn ($block, $display): array => [$display->text('Ada')->label('Name'), $block->table(CustomerTable::class)], 'table'],
    'a table in a section in columns' => [fn ($block, $display): array => [$block->grid([$block->section([$block->table(CustomerTable::class)])->title('Deep'), $display->text('Ada')->label('Name')])->columns(2, from: Screen::Medium)], 'table'],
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

it('refuses, inside a display, grids and sections that make no sense, as on a page, saying pieces', function (Closure $inside, string $message): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe(str_replace('{page}', ConfiguredLayoutPage::class, $message));
})->with([
    'a span wider than the grid' => [
        fn ($block, $display): array => [$display->grid([$display->text('Ada')->span(4)->label('Name'), $display->text('1')->label('Id')])->columns(3, from: Screen::Small)],
        'A display of the page [{page}] has a piece of a grid that takes 4 columns, and the grid has at most 3. A piece takes from 1 column to the most the grid has: write ->span(3) or fewer, or give the grid more columns.',
    ],
    'a grid with nothing' => [
        fn ($block, $display): array => [$display->grid([])],
        'A display of the page [{page}] has a grid with no piece. A grid places at least one piece.',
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
