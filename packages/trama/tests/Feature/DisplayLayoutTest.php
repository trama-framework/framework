<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Record\RequestRecord;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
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

/** The account and its numbers, as the dashboard writes them: two cards side by side, columns inside the first. */
function cardsOfACustomer(bool $withPage = true): Closure
{
    return static function ($block) use ($withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->columns([
                $block->section('Customer', [
                    $block->columns([
                        $display->value('Name', $customer?->name)->size(Size::Large),
                        $display->value('Id', $customer?->id),
                    ])->widths([2, 1]),
                ]),
                $block->section('Contact', [
                    $display->value('Email', $customer?->email),
                ]),
            ])->widths([2, 3]),
        ])->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    };
}

it('lays the values of a display out in columns and sections nested in one another, with the views and the proportions of a page', function (): void {
    config()->set('layout-blocks', cardsOfACustomer());

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toMatch('#class="trama-display trama-display-unframed".*--trama-columns: minmax\(0, 2fr\) minmax\(0, 3fr\).*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-columns: minmax\(0, 2fr\) minmax\(0, 1fr\).*Ada Lovelace.*<h2 class="fi-section-header-heading">Contact</h2>.*ada.lovelace@example.com#s')
        ->and(valuesDrawn($html))->toBe([
            'Name' => ['trama-display-size-large trama-display-weight-normal trama-display-color-default', 'Ada Lovelace'],
            'Id' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', '1'],
            'Email' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'ada.lovelace@example.com'],
        ])
        // In columns each value is a column of its own; in a section, values written one after the other are drawn together.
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

it('draws the skeleton of a display laid out as it will be: its columns, its sections with their titles, a grey bar for each value, and asks nothing', function (): void {
    config()->set('layout-blocks', cardsOfACustomer(withPage: false));

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe([])
        ->and($html)->toMatch('#class="trama-display trama-skeleton trama-display-unframed"\s+aria-busy="true"#')
        ->toMatch('#--trama-columns: minmax\(0, 2fr\) minmax\(0, 3fr\).*<h2 class="fi-section-header-heading">Customer</h2>.*--trama-columns: minmax\(0, 2fr\) minmax\(0, 1fr\).*<h2 class="fi-section-header-heading">Contact</h2>#s')
        ->not->toContain('Ada Lovelace')
        ->and(substr_count($html, '<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>'))->toBe(3);

    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    expect(array_keys(valuesDrawn($loaded)))->toBe(['Name', 'Id', 'Email'])
        ->and($loaded)->toContain('<h2 class="fi-section-header-heading">Customer</h2>', '<h2 class="fi-section-header-heading">Contact</h2>');
});

it('draws a frame around a display of values, or of columns of values, and none around one that holds a section, at any depth', function (Closure $content, bool $framed): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->render($content(new BlockFactory, $display))->render();

    expect(str_contains($html, 'trama-display-unframed'))->toBe(! $framed)
        ->and($html)->toContain('class="trama-display');
})->with([
    'values' => [fn ($block, $display): array => [$display->value('Name', 'Ada')], true],
    'columns of values' => [fn ($block, $display): array => [$block->columns([$display->value('Name', 'Ada'), $display->value('Id', '1')])], true],
    'a section' => [fn ($block, $display): array => [$block->section('Customer', [$display->value('Name', 'Ada')])], false],
    'a section inside columns' => [fn ($block, $display): array => [$block->columns([$display->value('Name', 'Ada'), $block->section('Contact', [$display->value('Email', 'ada@example.com')])])], false],
]);

it('refuses a block inside the function of a display, at any depth, naming the page, before it asks anything', function (Closure $inside, string $kind, bool $withPage): void {
    config()->set('layout-blocks', static function ($block) use ($inside, $withPage): array {
        $display = $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1');

        return [$withPage ? $display->withPage() : $display];
    });

    $paths = pathsAskedFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class."] holds a {$kind}. Inside a display, columns and sections hold values, \$display->value(...), and no block: place the {$kind} on the page, beside the display.")
        // Refused while the record is still to be read, or before it is read: a display that comes with its page reads it first.
        ->and($paths->getArrayCopy())->toBe($withPage ? ['/customers/1'] : []);
})->with([
    'a table among the values' => [fn ($block, $display): array => [$display->value('Name', 'Ada'), $block->table(CustomerTable::class)], 'table'],
    'a table in a section in columns' => [fn ($block, $display): array => [$block->columns([$block->section('Deep', [$block->table(CustomerTable::class)]), $display->value('Name', 'Ada')])], 'table'],
    'a display in a section' => [fn ($block, $display): array => [$block->section('Nested', [$block->display(fn (DisplayFactory $inner): array => [])])], 'display'],
])->with(['loads apart' => [false], 'comes with its page' => [true]]);

it('refuses a value outside a display, on the page or in an organiser of the page, naming the page and the value', function (Closure $placed): void {
    config()->set('layout-blocks', static fn ($block): array => $placed($block, new DisplayFactory));

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class."] has the value [Name] outside a display. A value is of a display, inside its function: \$block->display(fn (DisplayFactory \$display, ?Model \$record): array => [\$display->value('Name', ...)]).");
})->with([
    'on the page' => [fn ($block, $display): array => [$display->value('Name', 'Ada')]],
    'in a section of the page' => [fn ($block, $display): array => [$block->section('Loose', [$display->value('Name', 'Ada')])]],
    'in columns of the page' => [fn ($block, $display): array => [$block->columns([$block->table(CustomerTable::class), $display->value('Name', 'Ada')])]],
]);

it('refuses flush() on a section inside a display: its values have no frame to take off', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $block->section('Customer', [$display->value('Name', $customer?->name)])->flush(),
        ])->record(CustomerSource::class, '1'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class.'] has the section [Customer] written flush(). flush() takes the frame off the blocks a section holds; inside a display a section holds values, which have none: remove flush().');
});

it('refuses, inside a display, columns and sections that make no sense, as on a page, saying values', function (Closure $inside, string $message): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => $inside($block, $display))->record(CustomerSource::class, '1'),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe(str_replace('{page}', ConfiguredLayoutPage::class, $message));
})->with([
    'widths of another count' => [
        fn ($block, $display): array => [$block->columns([$display->value('Name', 'Ada'), $display->value('Id', '1')])->widths([2, 1, 1])],
        'The page [{page}] has columns of 2 values with 3 widths. widths() gives one proportion a value, in their order: widths([2, 1]) for two values.',
    ],
    'a width below 1' => [
        fn ($block, $display): array => [$block->columns([$display->value('Name', 'Ada'), $display->value('Id', '1')])->widths([2, 0.5])],
        'The page [{page}] has columns with the width [0.5]. A width is a proportion of 1 or more: widths([2, 1]) makes the first column twice as wide as the second.',
    ],
    'columns with nothing' => [
        fn ($block, $display): array => [$block->columns([])],
        'The page [{page}] has columns with no value. Columns place at least one value, one a column.',
    ],
    'a section with nothing' => [
        fn ($block, $display): array => [$block->section('Empty', [])],
        "A display of the page [{page}] has the section [Empty] with no value. A section groups at least one value: \$block->section('Empty', [\$display->value(...)]).",
    ],
]);

it('refuses wide() on a value, pointing to columns and their widths', function (): void {
    expect(fn () => (new DisplayFactory)->value('Signed in as', 'Ada')->wide())
        ->toThrow(LogicException::class, "The value [Signed in as] of a display is written wide(), which is gone. A value takes more room in columns: \$block->columns([\$display->value('Signed in as', ...), \$display->value(...)])->widths([2, 1]).");
});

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
