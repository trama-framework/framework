<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\GridCellTable;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * An item of a grid is never wider than its cell, in a real browser. Two
 * sides of it: in a grid at the center or at the right, what does not fit
 * stays within its cell, as in a grid with no alignment; and a grid with no
 * alignment, or at the left, draws box by box as it does with the limit of
 * its items taken out.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/** A word no cell of these tests has room for, and that breaks nowhere. */
function aWordWiderThanAnyCell(): string
{
    return str_repeat('AcmeLoomAndShuttle', 24);
}

/** Everything the page loads apart, loaded: its blocks, its pictures and its fonts. */
function everythingLoaded(): string
{
    return 'document.querySelector(".trama-skeleton") === null && document.fonts.status === "loaded" && '.picturesLoaded();
}

/**
 * The box of every element of every grid that places nothing: one with no
 * alignment, or at the left, that stands in no grid at the center or at the
 * right. A line for each element, in the order of the document.
 *
 * @return list<string>
 */
function boxesOfTheGridsThatPlaceNothing(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        (() => {
            const placesNothing = (grid) => {
                for (let at = grid; at !== null && at !== undefined; at = at.parentElement?.closest('.trama-grid')) {
                    if (getComputedStyle(at).justifyItems !== 'normal') {
                        return false
                    }
                }

                return true
            }
            const round = (number) => Math.round(number * 100) / 100

            return [...document.querySelectorAll('.trama-grid')].filter(placesNothing).flatMap((grid, position) => [grid, ...grid.querySelectorAll('*')].map((element) => {
                const box = element.getBoundingClientRect()

                return [position, element.tagName, element.className?.baseVal ?? element.className, round(box.left), round(box.top), round(box.width), round(box.height)].join(' ')
            }))
        })()
    JS);
}

/** The widest an item of a grid may be, as the browser computed it: of each item of the page, each value once. */
function limitsOfTheItems(mixed $page): array
{
    return (array) $page->script('[...new Set([...document.querySelectorAll(".trama-grid-item")].map((item) => getComputedStyle(item).maxWidth))]');
}

/** Takes the limit of the width of an item out of the page, as the stylesheet was without it. */
function takeTheLimitOut(mixed $page): void
{
    $page->script('(() => { const style = document.createElement("style"); style.textContent = ".trama-grid-item { max-width: none }"; document.head.append(style); return true })()');
}

/**
 * Whether a box is inside a room, from its left edge to its right one.
 *
 * @param  array{0: float, 1: float}  $box
 * @param  array{0: float, 1: float}  $room
 */
function within(array $box, array $room): bool
{
    return $box[0] >= $room[0] - 1 && $box[1] <= $room[1] + 1;
}

/**
 * Whether a box takes a room whole, from edge to edge.
 *
 * @param  array{0: float, 1: float}  $box
 * @param  array{0: float, 1: float}  $room
 */
function takesWhole(array $box, array $room): bool
{
    return abs($box[0] - $room[0]) < 1.5 && abs($box[1] - $room[1]) < 1.5;
}

it('draws every grid with no alignment, or at the left, box by box as with the limit of its items taken out: spans, starts, a grid that stretches, what is wider than its cell', function (int $width): void {
    $picture = static fn ($place, Size $size = Size::ExtraLarge) => $place->image(GalleryPictures::LOGO, 'Acme')->size($size);
    $long = 'The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again';

    config()->set('layout-blocks', static fn ($block): array => [
        // A grid that stretches, with a table, a section and a stack.
        $block->grid([
            $block->table(CustomerTable::class),
            $block->section([$block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1')])->title('Customer'),
            $block->stack([$block->text(aWordWiderThanAnyCell()), $picture($block)]),
        ])->columns(3)->verticalAlignment(VerticalAlignment::Stretch),
        // Items that span, take the whole row and begin at a column, wider than their room and not.
        $block->grid([
            $block->text(aWordWiderThanAnyCell())->span(2),
            $picture($block),
            $block->text($long)->spanFull(),
            $picture($block)->spanFull(),
            $block->text('Acme'),
            $picture($block)->start(3),
            $block->text($long)->span(2, from: Screen::Medium)->start(2, from: Screen::Medium),
        ])->columns(3),
        // At the left, written, and with columns from a screen only.
        $block->grid([$block->text(aWordWiderThanAnyCell()), $picture($block), $block->text('Acme')])->columns(2)->horizontalAlignment(HorizontalAlignment::Left),
        $block->grid([$picture($block), $block->text($long), $block->text(aWordWiderThanAnyCell())])->columns(2, from: Screen::Medium),
        // With no columns, and a grid inside a grid.
        $block->grid([$picture($block), $block->grid([$block->text(aWordWiderThanAnyCell()), $picture($block, Size::Small)])->columns(2)]),
        // In a stack at the center, where it is as wide as what it holds.
        $block->stack([$block->grid([$picture($block, Size::Small), $block->text('Acme')])->columns(2)])->horizontalAlignment(HorizontalAlignment::Center),
        // The witness, last so that nothing above moves with it: a grid at the center, which the limit does change.
        $block->grid([$block->text(aWordWiderThanAnyCell()), $block->text('Acme')])->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 8 && document.querySelectorAll(".fi-ta-row").length > 0 && document.querySelector(".trama-display")?.innerText.includes("Ada Lovelace") === true && '.everythingLoaded(), 'the eight grids, the table and the display loaded');

    $witness = static fn (): array => gridsAcross($page)[7]['items'][0];

    $limited = boxesOfTheGridsThatPlaceNothing($page);
    $witnessLimited = $witness();

    expect(limitsOfTheItems($page))->toBe(['100%'])
        // Seven grids place nothing; the one at the center is left out.
        ->and(count(array_unique(array_map(static fn (string $box): string => explode(' ', $box)[0], $limited))))->toBe(7)
        ->and(count($limited))->toBeGreaterThan(60);

    takeTheLimitOut($page);

    expect(limitsOfTheItems($page))->toBe(['none'])
        ->and(boxesOfTheGridsThatPlaceNothing($page))->toBe($limited)
        // The limit was really out: the item of the grid at the center is wider than it was.
        ->and($witness()['width'])->toBeGreaterThan($witnessLimited['width'] + 20);

    $page->assertNoJavaScriptErrors();
})->with(['a wide screen' => [1280], 'between Screen::Medium and Screen::Large' => [800], 'a phone' => [390]]);

it('draws a grid with no alignment in a cell of a table box by box as with the limit of its items taken out', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(GridCellTable::class)]);

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelectorAll(".fi-ta-row .trama-grid").length >= 3 && '.everythingLoaded(), 'the rows of the table and their pictures');

    $limited = boxesOfTheGridsThatPlaceNothing($page);

    // One grid with no alignment in each row, a picture and a text in it.
    expect(limitsOfTheItems($page))->toBe(['100%'])
        ->and(count($limited))->toBeGreaterThanOrEqual(5)
        ->and((int) $page->script('document.querySelectorAll(".fi-ta-row").length'))->toBe(count(array_unique(array_map(static fn (string $box): string => explode(' ', $box)[0], $limited))));

    takeTheLimitOut($page);

    expect(limitsOfTheItems($page))->toBe(['none'])
        ->and(boxesOfTheGridsThatPlaceNothing($page))->toBe($limited);

    $page->assertNoJavaScriptErrors();
});

it('shrinks a picture larger than its cell to its cell in an aligned grid, as wide as in a grid with no alignment, and nothing of it out of the screen', function (HorizontalAlignment $alignment, int $width): void {
    $pictures = static fn (DisplayFactory $display): array => array_map(static fn (): mixed => $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::ExtraLarge), range(1, 3));

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid($pictures($display))->columns(3),
        $display->grid($pictures($display))->columns(3)->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 2 && '.everythingLoaded(), 'the two grids and their pictures');

    [$plain, $aligned] = gridsAcross($page);

    foreach ($aligned['items'] as $position => $item) {
        $cell = $aligned['tracks'][$position];
        $picture = $item['picture'];

        // The picture is 576 pixels wide at this size, wider than any of these cells.
        expect($cell[1] - $cell[0])->toBeLessThan(500)
            ->and(within([$item['left'], $item['right']], $cell))->toBeTrue()
            ->and(within($picture, $cell))->toBeTrue()
            ->and(abs(($picture[1] - $picture[0]) - ($plain['items'][$position]['picture'][1] - $plain['items'][$position]['picture'][0])))->toBeLessThan(1)
            ->and($picture[1] - $picture[0])->toBeGreaterThan(20);
    }

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'in the center, on a wide screen' => [HorizontalAlignment::Center, 1280],
    'in the center, on a phone' => [HorizontalAlignment::Center, 390],
    'at the right, on a wide screen' => [HorizontalAlignment::Right, 1280],
    'at the right, on a phone' => [HorizontalAlignment::Right, 390],
]);

it('scrolls a table too wide for its cell inside itself on a phone, its first column in sight and its last one reached by the scroll', function (?HorizontalAlignment $alignment, int $columns): void {
    config()->set('layout-blocks', static function ($block) use ($alignment, $columns): array {
        $grid = $block->grid([$block->table(CustomerTable::class), $block->text('Acme')])->columns($columns);

        return [$alignment === null ? $grid : $grid->horizontalAlignment($alignment)];
    });

    $page = openTheLayout('/layout/any', 390);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && document.querySelectorAll(".fi-ta-row").length > 0 && '.everythingLoaded(), 'the grid and its table loaded');

    [$grid] = gridsAcross($page);
    $cell = $grid['tracks'][0];
    $item = $grid['items'][0];

    $scrolled = $page->script(<<<'JS'
        (() => {
            const item = document.querySelector('.trama-grid > .trama-grid-item')
            const scroller = [...item.querySelectorAll('*')].find((element) => ['auto', 'scroll'].includes(getComputedStyle(element).overflowX) && element.scrollWidth > element.clientWidth + 1)

            if (scroller === undefined) {
                return null
            }

            const heads = [...scroller.querySelectorAll('thead th')]
            const across = (element) => { const box = element.getBoundingClientRect(); return [box.left, box.right] }
            const before = { scroller: across(scroller), first: across(heads[0]), last: across(heads[heads.length - 1]) }

            scroller.scrollLeft = scroller.scrollWidth
            const after = { at: scroller.scrollLeft, last: across(heads[heads.length - 1]) }

            scroller.scrollLeft = 0

            return { heads: heads.length, before, after, back: across(heads[0]), screen: document.documentElement.clientWidth }
        })()
    JS);

    // The item takes its cell whole and no more, at any alignment: the table does not fit.
    expect(takesWhole([$item['left'], $item['right']], $cell))->toBeTrue()
        ->and($scrolled)->not->toBeNull('Nothing inside the item of the table scrolls across.');

    expect($scrolled['heads'])->toBeGreaterThanOrEqual(3)
        // What scrolls is inside the cell, and inside the screen.
        ->and(within($scrolled['before']['scroller'], $cell))->toBeTrue()
        ->and(within($scrolled['before']['scroller'], [0, $scrolled['screen']]))->toBeTrue()
        // Before any scroll the first column begins inside it, and the last one ends out of it.
        ->and($scrolled['before']['first'][0])->toBeGreaterThanOrEqual($scrolled['before']['scroller'][0] - 1)
        ->and($scrolled['before']['last'][1])->toBeGreaterThan($scrolled['before']['scroller'][1] + 1)
        // Scrolled to its end, the last column ends inside it.
        ->and($scrolled['after']['at'])->toBeGreaterThan(0)
        ->and($scrolled['after']['last'][1])->toBeLessThanOrEqual($scrolled['before']['scroller'][1] + 1)
        // And back, the first column is where it was.
        ->and(abs($scrolled['back'][0] - $scrolled['before']['first'][0]))->toBeLessThan(0.5)
        // The page itself does not scroll across.
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'with no alignment, two columns' => [null, 2],
    'in the center, two columns' => [HorizontalAlignment::Center, 2],
    'at the right, two columns' => [HorizontalAlignment::Right, 2],
    'with no alignment, three columns' => [null, 3],
    'in the center, three columns' => [HorizontalAlignment::Center, 3],
    'at the right, three columns' => [HorizontalAlignment::Right, 3],
]);

it('limits an item to its cell under and over the screen its grid is aligned from, placing the short item beside it only from that screen', function (int $width, string $fromMedium, string $untilLarge): void {
    $pair = static fn (DisplayFactory $display): array => [$display->text(aWordWiderThanAnyCell()), $display->text('Acme')];

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
        $display->grid($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Right)->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
    ], $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 2 && '.everythingLoaded(), 'the two grids');

    $grids = gridsAcross($page);

    $placed = static function (array $grid): string {
        [$wide, $short] = $grid['items'];

        // Whatever the screen says, the item wider than its cell takes its cell whole, its word beginning at its left edge.
        expect(takesWhole([$wide['left'], $wide['right']], $grid['tracks'][0]))->toBeTrue()
            ->and(abs($wide['lines'][0][0] - $grid['tracks'][0][0]))->toBeLessThan(1.5);

        return match (true) {
            takesWhole([$short['left'], $short['right']], $grid['tracks'][1]) && atTheLeftOf($short['lines'][0], $grid['tracks'][1]) => 'fills',
            inTheMiddleOf([$short['left'], $short['right']], $grid['tracks'][1]) => 'center',
            atTheRightOf([$short['left'], $short['right']], $grid['tracks'][1]) => 'right',
            default => 'nowhere known',
        };
    };

    expect([$placed($grids[0]), $placed($grids[1])])->toBe([$fromMedium, $untilLarge]);

    $page->assertNoJavaScriptErrors();
})->with([
    'a phone' => [390, 'fills', 'right'],
    'under Screen::Medium' => [700, 'fills', 'right'],
    'from Screen::Medium' => [800, 'center', 'right'],
    'from Screen::Large' => [1100, 'center', 'fills'],
]);

it('limits an item of an aligned grid that spans columns, takes the whole row or begins at a column to the room it takes, and not to one column', function (HorizontalAlignment $alignment): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([
            $display->text(aWordWiderThanAnyCell())->span(2),
            $display->text('Acme'),
            $display->text(aWordWiderThanAnyCell())->spanFull(),
            $display->text('Loom'),
            $display->text(aWordWiderThanAnyCell())->start(3),
        ])->columns(3)->horizontalAlignment($alignment),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && '.everythingLoaded(), 'the grid');

    [$grid] = gridsAcross($page);
    [$spanned, , $whole, , $started] = $grid['items'];
    $across = static fn (array $item): array => [$item['left'], $item['right']];

    expect($grid['tracks'])->toHaveCount(3)
        ->and(takesWhole($across($spanned), [$grid['tracks'][0][0], $grid['tracks'][1][1]]))->toBeTrue()
        ->and(takesWhole($across($whole), [$grid['left'], $grid['right']]))->toBeTrue()
        ->and(takesWhole($across($started), $grid['tracks'][2]))->toBeTrue();

    // Each long word begins at the left edge of its room, where it can be read.
    foreach ([[$spanned, $grid['tracks'][0][0]], [$whole, $grid['left']], [$started, $grid['tracks'][2][0]]] as [$item, $left]) {
        expect(abs($item['lines'][0][0] - $left))->toBeLessThan(1.5);
    }

    $page->assertNoJavaScriptErrors();
})->with(['in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('keeps in an aligned grid that stretches a table, a section and a stack inside their cells, each as tall as the tallest', function (HorizontalAlignment $alignment, int $width): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([
            $block->table(CustomerTable::class),
            $block->section([$block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1')])->title('Customer'),
            $block->stack([$block->text('Acme'), $block->image(GalleryPictures::LOGO, 'Acme')->size(Size::ExtraLarge)]),
        ])->columns(3)->horizontalAlignment($alignment)->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && document.querySelectorAll(".fi-ta-row").length > 0 && document.querySelector(".trama-display")?.innerText.includes("Ada Lovelace") === true && '.everythingLoaded(), 'the grid, the table and the display loaded');

    [$grid] = gridsAcross($page);

    expect($grid['items'])->toHaveCount(3);

    foreach ($grid['items'] as $position => $item) {
        expect(within([$item['left'], $item['right']], $grid['tracks'][$position]))->toBeTrue()
            ->and(abs($item['top'] - $grid['items'][0]['top']))->toBeLessThan(1)
            ->and(abs($item['bottom'] - $grid['items'][0]['bottom']))->toBeLessThan(1);
    }

    expect(within($grid['items'][2]['picture'], $grid['tracks'][2]))->toBeTrue()
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'in the center, on a wide screen' => [HorizontalAlignment::Center, 1280],
    'in the center, on a phone' => [HorizontalAlignment::Center, 390],
    'at the right, on a wide screen' => [HorizontalAlignment::Right, 1280],
    'at the right, on a phone' => [HorizontalAlignment::Right, 390],
]);

it('keeps an aligned grid inside a cell of an aligned grid within that cell, and its own items within theirs', function (HorizontalAlignment $outside, HorizontalAlignment $inside): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([
            $display->grid([$display->text(aWordWiderThanAnyCell()), $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::ExtraLarge)])->columns(2)->horizontalAlignment($inside),
            $display->text('Acme'),
        ])->columns(2)->horizontalAlignment($outside),
    ], 800);
    until($page, 'document.querySelectorAll(".trama-grid").length === 2 && '.everythingLoaded(), 'the two grids and the picture');

    [$outer, $inner] = gridsAcross($page);

    // The grid inside holds what does not fit: it takes the cell whole, and no more.
    expect(takesWhole([$inner['left'], $inner['right']], $outer['tracks'][0]))->toBeTrue()
        ->and(within([$outer['items'][0]['left'], $outer['items'][0]['right']], $outer['tracks'][0]))->toBeTrue();

    foreach ($inner['items'] as $position => $item) {
        expect(within([$item['left'], $item['right']], $inner['tracks'][$position]))->toBeTrue()
            ->and($inner['tracks'][$position][0])->toBeGreaterThanOrEqual($outer['tracks'][0][0] - 1)
            ->and($inner['tracks'][$position][1])->toBeLessThanOrEqual($outer['tracks'][0][1] + 1);
    }

    expect(within($inner['items'][1]['picture'], $inner['tracks'][1]))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'a grid at the right in one at the center' => [HorizontalAlignment::Center, HorizontalAlignment::Right],
    'a grid at the center in one at the right' => [HorizontalAlignment::Right, HorizontalAlignment::Center],
]);
