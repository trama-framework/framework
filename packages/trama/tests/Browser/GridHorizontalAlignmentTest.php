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
 * The horizontal alignment of a grid, as a project writes it, in a real
 * browser: items that span, grids inside grids and stacks, several screens
 * on one grid, a grid that stretches, one item and many, a text that breaks,
 * the blocks of a page and a cell of a table. Every measure is taken from
 * the tracks the browser laid out, never from a class.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/**
 * Every grid of the page, in the order of the document: its box, its
 * alignments as computed, the left and right edge of each of its column
 * tracks, and each item with its box, its picture and each line of its text.
 *
 * @return list<array{left: float, right: float, width: float, justifyItems: string, textAlign: string, tracks: list<array{0: float, 1: float}>, items: list<array{left: float, right: float, top: float, bottom: float, width: float, picture: ?array{0: float, 1: float}, lines: list<array{0: float, 1: float}>}>}>
 */
function gridsAcross(mixed $page, string $within = 'body'): array
{
    return (array) $page->script(<<<JS
        [...document.querySelector('{$within}').querySelectorAll('.trama-grid')].map((grid) => {
            const style = getComputedStyle(grid)
            const box = grid.getBoundingClientRect()
            const gap = parseFloat(style.columnGap) || 0
            let at = box.left
            const tracks = style.gridTemplateColumns.split(' ').map((width) => { const track = [at, at + parseFloat(width)]; at += parseFloat(width) + gap; return track })

            return {
                left: box.left,
                right: box.right,
                width: box.width,
                justifyItems: style.justifyItems,
                textAlign: style.textAlign,
                tracks,
                items: [...grid.children].map((item) => {
                    const place = item.getBoundingClientRect()
                    const picture = item.querySelector('img')?.getBoundingClientRect()
                    const walker = document.createTreeWalker(item, NodeFilter.SHOW_TEXT)
                    const rects = []
                    while (walker.nextNode()) {
                        const range = document.createRange()
                        range.selectNodeContents(walker.currentNode)
                        rects.push(...[...range.getClientRects()].filter((rect) => rect.width > 0))
                    }
                    const tops = [...new Set(rects.map((rect) => Math.round(rect.top)))]

                    return {
                        left: place.left,
                        right: place.right,
                        top: place.top,
                        bottom: place.bottom,
                        width: place.width,
                        picture: picture ? [picture.left, picture.right] : null,
                        lines: tops.map((top) => { const same = rects.filter((rect) => Math.round(rect.top) === top); return [Math.min(...same.map((rect) => rect.left)), Math.max(...same.map((rect) => rect.right))] }),
                    }
                }),
            }
        })
    JS);
}

/** The pictures of the page loaded. */
function picturesLoaded(): string
{
    return '[...document.querySelectorAll(".trama-grid img")].every((picture) => picture.complete && picture.naturalWidth > 0)';
}

/**
 * Whether a box stands in the middle of a room, with room to spare at each side.
 *
 * @param  array{0: float, 1: float}  $box
 * @param  array{0: float, 1: float}  $room
 */
function inTheMiddleOf(array $box, array $room): bool
{
    return abs(($box[0] - $room[0]) - ($room[1] - $box[1])) < 2 && $box[0] - $room[0] > 10;
}

/**
 * Whether a box ends where a room ends, with room to spare at its left.
 *
 * @param  array{0: float, 1: float}  $box
 * @param  array{0: float, 1: float}  $room
 */
function atTheRightOf(array $box, array $room): bool
{
    return abs($room[1] - $box[1]) < 1.5 && $box[0] - $room[0] > 10;
}

/**
 * Whether a box begins where a room begins, with room to spare at its right.
 *
 * @param  array{0: float, 1: float}  $box
 * @param  array{0: float, 1: float}  $room
 */
function atTheLeftOf(array $box, array $room): bool
{
    return abs($box[0] - $room[0]) < 1.5 && $room[1] - $box[1] > 10;
}

/** A display of the layout page that holds what the function answers. */
function aDisplayOfGrids(Closure $items, int $width = 1280): mixed
{
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display): array => $items($display))->record(CustomerSource::class, '1')->withPage(),
    ]);

    return openTheLayout('/layout/any', $width);
}

it('places an item that spans columns, takes the whole row or begins at a column in the room it takes of an aligned grid', function (): void {
    $picture = static fn (DisplayFactory $display) => $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small);

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([$picture($display)->spanFull(), $display->text('Acme'), $display->text('Loom')])->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
        $display->grid([$picture($display)->span(2), $display->text('Acme')])->columns(3)->horizontalAlignment(HorizontalAlignment::Right),
        $display->grid([$display->text('Acme'), $picture($display)->start(3)])->columns(3)->horizontalAlignment(HorizontalAlignment::Center),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 3 && '.picturesLoaded(), 'the three grids and their pictures');

    [$whole, $spanned, $started] = gridsAcross($page);

    // The whole row: the picture in the middle of the grid, each text in the middle of its own cell under it.
    expect(inTheMiddleOf($whole['items'][0]['picture'], [$whole['left'], $whole['right']]))->toBeTrue()
        ->and(inTheMiddleOf($whole['items'][1]['lines'][0], $whole['tracks'][0]))->toBeTrue()
        ->and(inTheMiddleOf($whole['items'][2]['lines'][0], $whole['tracks'][1]))->toBeTrue()
        ->and($whole['items'][1]['top'])->toBeGreaterThanOrEqual($whole['items'][0]['bottom']);

    // Two columns of three, at the right: the picture ends where the second column ends, the text where the third does.
    expect(atTheRightOf($spanned['items'][0]['picture'], [$spanned['tracks'][0][0], $spanned['tracks'][1][1]]))->toBeTrue()
        ->and(atTheRightOf($spanned['items'][1]['lines'][0], $spanned['tracks'][2]))->toBeTrue();

    // Begins at the third column: in the middle of that column.
    expect(inTheMiddleOf($started['items'][1]['picture'], $started['tracks'][2]))->toBeTrue()
        ->and(inTheMiddleOf($started['items'][0]['lines'][0], $started['tracks'][0]))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('passes to a grid inside an aligned grid or an aligned stack the alignment of its text, and not the placing of its items', function (): void {
    $inner = static fn (DisplayFactory $display) => $display->grid([$display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small), $display->text('Acme Loom and Shuttle Company')])->columns(2);

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([$inner($display), $display->text('Acme')])->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
        $display->stack([$inner($display)])->horizontalAlignment(HorizontalAlignment::Center),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 3 && '.picturesLoaded(), 'the three grids and their pictures');

    [$outer, $inAGrid, $inAStack] = gridsAcross($page);
    $stack = $page->script('(() => { const box = document.querySelector(".trama-stack").getBoundingClientRect(); return [box.left, box.right] })()');

    // The grid inside is an item as any other: as wide as what it holds, in the middle of its cell and of its stack.
    expect($outer['justifyItems'])->toBe('center')
        ->and(inTheMiddleOf([$inAGrid['left'], $inAGrid['right']], $outer['tracks'][0]))->toBeTrue()
        ->and(inTheMiddleOf([$inAStack['left'], $inAStack['right']], $stack))->toBeTrue();

    foreach ([$inAGrid, $inAStack] as $grid) {
        // Its own items fill their cells, the picture at the left of its cell: the placing is not inherited.
        expect($grid['justifyItems'])->toBe('normal')
            ->and(abs($grid['items'][0]['width'] - ($grid['tracks'][0][1] - $grid['tracks'][0][0])))->toBeLessThan(1)
            ->and(abs($grid['items'][1]['width'] - ($grid['tracks'][1][1] - $grid['tracks'][1][0])))->toBeLessThan(1)
            ->and(atTheLeftOf($grid['items'][0]['picture'], $grid['tracks'][0]))->toBeTrue()
            // The alignment of the text is, as text-align.
            ->and($grid['textAlign'])->toBe('center');
    }

    $page->assertNoJavaScriptErrors();
});

it('places the items of a grid by the widest screen written that applies, a Left written for a wide screen undoing the center of a narrower one', function (int $width, string $several, array $centered): void {
    $pair = static fn (DisplayFactory $display): array => [$display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small), $display->text('Acme')];

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid($pair($display))->columns(2)
            ->horizontalAlignment(HorizontalAlignment::Right)
            ->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Small)
            ->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
        ...array_map(static fn (Screen $screen) => $display->grid($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Center, from: $screen), Screen::cases()),
    ], $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 5 && '.picturesLoaded(), 'the five grids and their pictures');

    $grids = gridsAcross($page);

    $placed = static function (array $grid): string {
        $picture = $grid['items'][0]['picture'];
        $fills = abs($grid['items'][0]['width'] - ($grid['tracks'][0][1] - $grid['tracks'][0][0])) < 1;

        return match (true) {
            $fills && atTheLeftOf($picture, $grid['tracks'][0]) && atTheLeftOf($grid['items'][1]['lines'][0], $grid['tracks'][1]) => 'fills',
            ! $fills && inTheMiddleOf($picture, $grid['tracks'][0]) && inTheMiddleOf($grid['items'][1]['lines'][0], $grid['tracks'][1]) => 'center',
            ! $fills && atTheRightOf($picture, $grid['tracks'][0]) && atTheRightOf($grid['items'][1]['lines'][0], $grid['tracks'][1]) => 'right',
            default => 'nowhere known',
        };
    };

    expect($placed($grids[0]))->toBe($several)
        ->and(array_map($placed, array_slice($grids, 1)))->toBe(array_map(static fn (bool $is): string => $is ? 'center' : 'fills', $centered));

    $page->assertNoJavaScriptErrors();
})->with([
    'under Screen::Small' => [600, 'right', [false, false, false, false]],
    'from Screen::Small' => [700, 'center', [true, false, false, false]],
    'from Screen::Medium' => [800, 'center', [true, true, false, false]],
    'from Screen::Large' => [1100, 'fills', [true, true, true, false]],
    'from Screen::ExtraLarge' => [1300, 'fills', [true, true, true, true]],
]);

it('keeps in an aligned grid that stretches the height of the tallest item, and each item where its alignment places it', function (): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([
            $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $display->stack([$display->text('Acme'), $display->text('Loom'), $display->text('Shuttle')]),
        ])->columns(2)->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Stretch),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && '.picturesLoaded(), 'the grid and its picture');

    [$grid] = gridsAcross($page);
    [$picture, $texts] = $grid['items'];

    expect(abs(($picture['bottom'] - $picture['top']) - ($texts['bottom'] - $texts['top'])))->toBeLessThan(1)
        ->and($texts['lines'])->toHaveCount(3)
        ->and(inTheMiddleOf($picture['picture'], $grid['tracks'][0]))->toBeTrue()
        ->and($picture['width'])->toBeLessThan(($grid['tracks'][0][1] - $grid['tracks'][0][0]) / 2);

    foreach ($texts['lines'] as $line) {
        expect(inTheMiddleOf($line, $grid['tracks'][1]))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
});

it('places one item alone, many items over several rows and a missing text, each in its own cell', function (): void {
    $picture = static fn (DisplayFactory $display) => $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small);

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([$picture($display)])->horizontalAlignment(HorizontalAlignment::Center),
        $display->grid([$picture($display), $display->text('Acme'), $display->text(null), $picture($display), $display->text('')])->columns(2)->horizontalAlignment(HorizontalAlignment::Right),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 2 && '.picturesLoaded(), 'the two grids and their pictures');

    [$one, $many] = gridsAcross($page);

    // With no columns() a grid has one column: its one item in the middle of it.
    expect($one['tracks'])->toHaveCount(1)
        ->and(inTheMiddleOf($one['items'][0]['picture'], [$one['left'], $one['right']]))->toBeTrue();

    // Five items in two columns: three rows, each item at the right edge of its own cell.
    expect($many['items'])->toHaveCount(5);

    foreach ($many['items'] as $position => $item) {
        expect(atTheRightOf([$item['left'], $item['right']], $many['tracks'][$position % 2]))->toBeTrue();
    }

    expect($many['items'][2]['top'])->toBeGreaterThanOrEqual($many['items'][0]['bottom'])
        ->and($many['items'][4]['top'])->toBeGreaterThanOrEqual($many['items'][2]['bottom'])
        // A missing text and an empty one draw their short dash, at the right as the rest.
        ->and($many['items'][2]['lines'])->not->toBe([])
        ->and($many['items'][4]['lines'])->not->toBe([]);

    $page->assertNoJavaScriptErrors();
});

it('keeps a long text of an aligned grid inside its cell, each of its lines where the alignment says', function (HorizontalAlignment $alignment): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([
            $display->text('The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread, ties it again and starts the loom once more, which takes most of a morning'),
            $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
        ])->columns(2)->horizontalAlignment($alignment),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && '.picturesLoaded(), 'the grid and its picture');

    [$grid] = gridsAcross($page);
    $text = $grid['items'][0];
    $cell = $grid['tracks'][0];

    expect(count($text['lines']))->toBeGreaterThan(1)
        ->and($text['left'])->toBeGreaterThanOrEqual($cell[0] - 1)
        ->and($text['right'])->toBeLessThanOrEqual($cell[1] + 1);

    foreach ($text['lines'] as $line) {
        expect($line[0])->toBeGreaterThanOrEqual($cell[0] - 1)
            ->and($line[1])->toBeLessThanOrEqual($cell[1] + 1);
    }

    // The last line is the short one: it shows where the lines stand.
    $last = $text['lines'][count($text['lines']) - 1];
    $across = [$text['left'], $text['right']];

    expect($alignment === HorizontalAlignment::Center ? abs(($last[0] - $across[0]) - ($across[1] - $last[1])) < 2 : abs($across[1] - $last[1]) < 1.5)->toBeTrue()
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('never begins an item of an aligned grid before the left edge of its cell, where nothing scrolls to it: a word longer than the cell too', function (HorizontalAlignment $alignment): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->grid([
            $display->text(str_repeat('AcmeLoomAndShuttle', 12)),
            $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
        ])->columns(2)->horizontalAlignment($alignment),
    ]);
    until($page, 'document.querySelectorAll(".trama-grid").length === 1 && '.picturesLoaded(), 'the grid and its picture');

    [$grid] = gridsAcross($page);
    $cell = $grid['tracks'][0];

    expect($grid['items'][0]['left'])->toBeGreaterThanOrEqual($cell[0] - 1)
        ->and($grid['items'][0]['lines'][0][0])->toBeGreaterThanOrEqual($cell[0] - 1);

    $page->assertNoJavaScriptErrors();
})->with(['in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('places the blocks of a page in an aligned grid, a table and a section as wide as what they hold and never wider than their cell', function (int $width): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([$block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small), $block->text('Acme')])->columns(2)->horizontalAlignment(HorizontalAlignment::Right),
        $block->grid([
            $block->table(CustomerTable::class),
            $block->section([$block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1')])->title('Customer'),
        ])->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 2 && document.querySelectorAll(".fi-ta-row").length > 0 && document.querySelector(".trama-skeleton") === null && document.querySelector(".trama-display")?.innerText.includes("Ada Lovelace") === true && '.picturesLoaded(), 'the two grids, the table and the display loaded');

    [$pieces, $blocks] = gridsAcross($page);

    // Pieces on the page itself, at the right: as in a display.
    expect(atTheRightOf($pieces['items'][0]['picture'], $pieces['tracks'][0]))->toBeTrue()
        ->and(atTheRightOf($pieces['items'][1]['lines'][0], $pieces['tracks'][1]))->toBeTrue();

    // A table and a section: each inside its cell, the same room at its left and at its right.
    foreach ($blocks['items'] as $position => $item) {
        $cell = $blocks['tracks'][$position];

        expect($item['left'])->toBeGreaterThanOrEqual($cell[0] - 1)
            ->and($item['right'])->toBeLessThanOrEqual($cell[1] + 1)
            ->and(abs(($item['left'] - $cell[0]) - ($cell[1] - $item['right'])))->toBeLessThan(2)
            ->and($item['width'])->toBeGreaterThan(40);
    }

    // The section holds one short text: narrower than its cell on a wide screen.
    if ($width >= 1280) {
        expect($blocks['items'][1]['width'])->toBeLessThan($blocks['tracks'][1][1] - $blocks['tracks'][1][0] - 20);
    }

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['a wide screen' => [1280], 'a phone' => [390]]);

it('places the items of a grid in a cell of a table by its horizontal alignment, a picture too', function (string $scheme): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(GridCellTable::class)]);

    $page = visit('/layout/any', ['colorScheme' => $scheme])
        ->resize(1280, 900)
        ->assertPathIs('/layout/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/layout/any');
    until($page, 'document.querySelectorAll(".fi-ta-row .trama-grid").length >= 3 && '.picturesLoaded(), 'the rows of the table and their pictures');

    [$center, $right, $none] = gridsAcross($page, '.fi-ta-row');

    foreach ([$center, $right, $none] as $grid) {
        // One column, as wide as the text under the picture, which is wider than the picture.
        expect($grid['tracks'])->toHaveCount(1)
            ->and($grid['items'])->toHaveCount(2)
            ->and($grid['width'])->toBeGreaterThan($grid['items'][0]['picture'][1] - $grid['items'][0]['picture'][0] + 40);
    }

    expect(inTheMiddleOf($center['items'][0]['picture'], [$center['left'], $center['right']]))->toBeTrue()
        ->and($center['items'][0]['width'])->toBeLessThan($center['width'] - 20)
        ->and($center['textAlign'])->toBe('center')
        ->and(atTheRightOf($right['items'][0]['picture'], [$right['left'], $right['right']]))->toBeTrue()
        ->and($right['items'][0]['width'])->toBeLessThan($right['width'] - 20)
        ->and($right['textAlign'])->toBeIn(['end', 'right'])
        ->and(atTheLeftOf($none['items'][0]['picture'], [$none['left'], $none['right']]))->toBeTrue()
        ->and(abs($none['items'][0]['width'] - $none['width']))->toBeLessThan(1);

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);
