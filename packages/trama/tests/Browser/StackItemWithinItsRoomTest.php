<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredCellTable;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * An item of a stack is never wider than the room of the stack, in a real
 * browser. Two sides of it: in a stack at the center or at the right, what
 * does not fit stays within the stack, as in a stack with no alignment; and
 * a stack with no alignment or at the left, a stack whose items fit, and
 * every row, draw box by box as they do with the limit taken out. A row has
 * no such limit: what it does with what does not fit is measured here too.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/**
 * Everything the page loads apart, loaded: its blocks, its fonts and every
 * picture of its content. A picture that waits to come into sight is asked
 * for now, so that nothing below the screen is measured before it has its size,
 * and none still shows the skeleton it has while its file loads.
 */
function contentLoaded(): string
{
    return 'document.querySelector(".trama-skeleton") === null && document.fonts.status === "loaded" && [...document.querySelectorAll(".fi-page-content img")].every((picture) => { picture.loading = "eager"; return picture.complete && picture.naturalWidth > 0 && ! picture.classList.contains("trama-loading") })';
}

/**
 * Every row and stack of the page, in the order of the document: its box,
 * which is its room, whether its items stand side by side, the limit it
 * gives its items, and each item with its box and each line of its text.
 * The limit is the widest an item may be as the browser computed it, of
 * every item that says no width of its own: the box of a piece, a grid,
 * another row or stack. Each value once.
 *
 * @return list<array{left: float, right: float, row: bool, limits: list<string>, items: list<array{left: float, right: float, width: float, lines: list<array{0: float, 1: float}>}>}>
 */
function containersAcross(mixed $page, string $within = '.fi-page-content'): array
{
    return (array) $page->script(<<<JS
        [...document.querySelector('{$within}').querySelectorAll('.trama-container')].map((container) => {
            const style = getComputedStyle(container)
            const box = container.getBoundingClientRect()

            return {
                left: box.left,
                right: box.right,
                row: style.flexDirection === 'row',
                limits: [...new Set([...container.children].filter((item) => item.matches('.trama-page-piece, .trama-display-piece, .trama-container, .trama-grid')).map((item) => getComputedStyle(item).maxWidth))],
                items: [...container.children].map((item) => {
                    const place = item.getBoundingClientRect()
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
                        width: place.width,
                        lines: tops.map((top) => { const same = rects.filter((rect) => Math.round(rect.top) === top); return [Math.min(...same.map((rect) => rect.left)), Math.max(...same.map((rect) => rect.right))] }),
                    }
                }),
            }
        })
    JS);
}

/**
 * The box of every element of the rows and stacks the limit is not to
 * change: all of them with $all, or else every one that stands in no stack
 * at the center or at the right. A line for each element, in the order of
 * the document.
 *
 * @return list<string>
 */
function boxesOfTheContainers(mixed $page, bool $all = false): array
{
    $all = $all ? 'true' : 'false';

    return (array) $page->script(<<<JS
        (() => {
            const places = (container) => { const style = getComputedStyle(container); return style.flexDirection === 'column' && ['center', 'flex-end'].includes(style.alignItems) }
            const kept = (container) => {
                for (let at = container; at !== null && at !== undefined; at = at.parentElement?.closest('.trama-container')) {
                    if (places(at)) {
                        return false
                    }
                }

                return true
            }
            const round = (number) => Math.round(number * 100) / 100

            return [...document.querySelectorAll('.fi-page-content .trama-container')].filter((container) => {$all} || kept(container)).flatMap((container, position) => [container, ...container.querySelectorAll('*')].map((element) => {
                const box = element.getBoundingClientRect()

                return [position, element.tagName, element.className?.baseVal ?? element.className, round(box.left), round(box.top), round(box.width), round(box.height)].join(' ')
            }))
        })()
    JS);
}

/**
 * Takes the limit of the width of an item of a stack out of the page, as the
 * stylesheet was without it: in the layer of the limit and after it, with a
 * selector that weighs as little, the value goes back to what it is with
 * the limit never written.
 */
function takeTheLimitOfTheStackOut(mixed $page): void
{
    $page->script('(() => { const style = document.createElement("style"); style.textContent = "@layer components { :where(.trama-container) > * { max-width: revert-layer } }"; document.head.append(style); return true })()');
}

/**
 * What scrolls across inside the first item of the first row or stack of
 * the page, or inside the item a selector names: its box, the first and the last head of its table before any
 * scroll, the last one scrolled to the end, and the first one back.
 *
 * @return ?array{heads: int, before: array{scroller: array{0: float, 1: float}, first: array{0: float, 1: float}, last: array{0: float, 1: float}}, after: array{at: float, last: array{0: float, 1: float}}, back: array{0: float, 1: float}, screen: float}
 */
function scrolledInsideTheFirstItem(mixed $page, string $item = '.fi-page-content .trama-container > *'): ?array
{
    return $page->script(<<<JS
        (() => {
            const item = document.querySelector('{$item}')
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
}

/**
 * A table that scrolls inside itself, within a room and within the screen:
 * its first column in sight before any scroll, its last one reached by it.
 *
 * @param  ?array<string, mixed>  $scrolled
 * @param  array{0: float, 1: float}  $room
 */
function expectScrolledWithin(?array $scrolled, array $room): void
{
    expect($scrolled)->not->toBeNull('Nothing inside the item of the table scrolls across.');

    expect($scrolled['heads'])->toBeGreaterThanOrEqual(3)
        ->and(within($scrolled['before']['scroller'], $room))->toBeTrue()
        ->and(within($scrolled['before']['scroller'], [0, $scrolled['screen']]))->toBeTrue()
        ->and($scrolled['before']['first'][0])->toBeGreaterThanOrEqual($scrolled['before']['scroller'][0] - 1)
        ->and($scrolled['before']['last'][1])->toBeGreaterThan($scrolled['before']['scroller'][1] + 1)
        ->and($scrolled['after']['at'])->toBeGreaterThan(0)
        ->and($scrolled['after']['last'][1])->toBeLessThanOrEqual($scrolled['before']['scroller'][1] + 1)
        ->and(abs($scrolled['back'][0] - $scrolled['before']['first'][0]))->toBeLessThan(0.5);
}

/**
 * Columns as each place writes them: a grid on a page, and in a display,
 * which has no grid, a section, which is the box too. The body of a section
 * is a grid, and is measured as one.
 *
 * @param  list<mixed>  $items
 */
function columnsIn(mixed $factory, array $items): GridBlock|SectionBlock
{
    return $factory instanceof BlockFactory ? $factory->grid($items) : $factory->section($items);
}

/** A page of the layout, or a display on it, that holds what the function answers from the factory of that place. */
function onAPageOrInADisplay(string $place, Closure $items, int $width): mixed
{
    if ($place === 'a display') {
        return aDisplayOfGrids($items, $width);
    }

    config()->set('layout-blocks', static fn ($block): array => $items($block));

    return openTheLayout('/layout/any', $width);
}

it('draws every stack with no alignment or at the left, and every row, box by box as with the limit of the stack taken out', function (int $width): void {
    $picture = static fn ($place, Size $size = Size::ExtraLarge) => $place->image(GalleryPictures::LOGO, 'Acme')->size($size);
    $long = 'The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again';

    config()->set('layout-blocks', static fn ($block): array => [
        // A stack of the blocks of a page: a section, a table and a stack inside it, with what is wider than its room.
        $block->stack([
            // The section first: a block loads when it comes into sight, and the table is longer than the screen.
            $block->section([$block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1')])->title('Customer'),
            $block->table(CustomerTable::class),
            $block->stack([$block->text(aWordWiderThanAnyCell()), $picture($block), $block->text($long)]),
        ]),
        // At the left, written, and with an avatar, which has a width of its own.
        $block->stack([$block->text(aWordWiderThanAnyCell()), $picture($block), $block->avatar(null, 'Acme Loom')->size(Size::ExtraLarge), $block->text('Acme')])->horizontalAlignment(HorizontalAlignment::Left),
        // Rows: with no alignment, at the center and at the right, with what fits and what does not, one that wraps, one from a screen.
        $block->row([$block->avatar(null, 'Acme Loom'), $block->text('Acme Loom')])->verticalAlignment(VerticalAlignment::Center),
        $block->row([$block->text(aWordWiderThanAnyCell()), $block->text('Acme')])->horizontalAlignment(HorizontalAlignment::Center),
        $block->row(array_map(static fn (int $number): mixed => $block->text('The Acme Loom and Shuttle Company of the valley, '.$number), range(1, 8)))->horizontalAlignment(HorizontalAlignment::Right),
        $block->row(array_map(static fn (int $number): mixed => $block->badge('Acme Loom and Shuttle '.$number), range(1, 12)))->wrap()->horizontalAlignment(HorizontalAlignment::Center),
        $block->row([$picture($block, Size::Small), $block->text($long), $block->badge('Customer')], from: Screen::Medium),
        // A row that holds a stack, and a stack that holds a row and a grid.
        $block->row([$picture($block, Size::Small), $block->stack([$block->text('Acme Loom'), $block->text($long)])]),
        $block->stack([$block->row([$block->text('Acme'), $block->text('Loom')]), $block->grid([$block->text(aWordWiderThanAnyCell()), $picture($block, Size::Small)])->columns(2)]),
        // In a grid that stretches.
        $block->grid([$block->stack([$block->text('Acme'), $picture($block)]), $block->stack([$block->text($long)])])->columns(2)->verticalAlignment(VerticalAlignment::Stretch),
        // The witness, last so that nothing above moves with it: a stack at the center, which the limit does change.
        $block->stack([$block->row(array_map(static fn (int $number): mixed => $block->badge('Acme Loom and Shuttle '.$number), range(1, 12)))])->horizontalAlignment(HorizontalAlignment::Center),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 16 && document.querySelectorAll(".fi-ta-row").length > 0 && document.querySelector(".trama-display")?.innerText.includes("Ada Lovelace") === true && '.contentLoaded(), 'the sixteen rows and stacks, the table and the display loaded');

    $witness = static function () use ($page): array {
        $containers = containersAcross($page);

        // The stack at the center is the one before the last: the last is the row it holds.
        return $containers[count($containers) - 2]['items'][0];
    };

    $limited = boxesOfTheContainers($page);
    $witnessLimited = $witness();

    // Fourteen rows and stacks are kept; the stack at the center and the row it holds are left out.
    expect(count(array_unique(array_map(static fn (string $box): string => explode(' ', $box)[0], $limited))))->toBe(14)
        ->and(count($limited))->toBeGreaterThan(120);

    // A stack gives its items the limit, on every screen it is a stack; a row gives none.
    $limits = static fn (bool $row): array => array_values(array_unique(array_merge(...array_column(array_filter(containersAcross($page), static fn (array $container): bool => $container['row'] === $row), 'limits'))));

    expect($limits(false))->toBe(['100%'])
        ->and($limits(true))->toBe(['none']);

    takeTheLimitOfTheStackOut($page);

    expect($limits(false))->toBe(['none'])
        ->and($limits(true))->toBe(['none'])
        ->and(boxesOfTheContainers($page))->toBe($limited)
        // The limit was really out: the item of the stack at the center is wider than it was.
        ->and($witness()['width'])->toBeGreaterThan($witnessLimited['width'] + 20);

    $page->assertNoJavaScriptErrors();
})->with(['a wide screen' => [1280], 'between Screen::Medium and Screen::Large' => [800], 'a phone' => [390], 'a narrow phone' => [320]]);

it('draws a stack at the center or at the right whose items fit box by box as with the limit taken out, an avatar as wide as it says', function (string $place, HorizontalAlignment $alignment, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->stack([
            $factory->avatar(null, 'Acme Loom')->size(Size::ExtraLarge),
            $factory->text('Acme Loom'),
            $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $factory->text('The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again'),
            $factory->row([$factory->badge('Open'), $factory->badge('In review')]),
            $factory->stack([$factory->text('Lisbon'), $factory->text('Portugal')]),
            // With their labels: as wide as what they hold. Two say their own alignment, and stand at that side.
            $factory->text('Acme Loom')->label('Name'),
            $factory->text('1,204')->horizontalAlignment(HorizontalAlignment::Left)->label('Followers'),
            $factory->code('make check')->horizontalAlignment(HorizontalAlignment::Right)->label('Command'),
        ])->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 3 && '.contentLoaded(), 'the stack and what it holds');

    $limited = boxesOfTheContainers($page, all: true);
    [$stack] = containersAcross($page);
    $room = [$stack['left'], $stack['right']];

    expect(count($limited))->toBeGreaterThan(12)
        ->and(count($stack['items']))->toBeGreaterThanOrEqual(7);

    // The avatar, the short text and the text with a label that says no alignment are as wide as what they hold, placed by the stack and not stretched by it.
    foreach ([$stack['items'][0], $stack['items'][1], $stack['items'][count($stack['items']) - 3]] as $item) {
        expect($item['width'])->toBeLessThan(($room[1] - $room[0]) / 2)
            ->and($alignment === HorizontalAlignment::Center ? inTheMiddleOf([$item['left'], $item['right']], $room) : atTheRightOf([$item['left'], $item['right']], $room))->toBeTrue();
    }

    // The two that say their own alignment are as wide as what they hold too, each at the side it says, whatever the stack says.
    [$saysLeft, $saysRight] = array_slice($stack['items'], -2);

    expect($saysLeft['width'])->toBeLessThan(($room[1] - $room[0]) / 2)
        ->and(atTheLeftOf([$saysLeft['left'], $saysLeft['right']], $room))->toBeTrue()
        ->and($saysRight['width'])->toBeLessThan(($room[1] - $room[0]) / 2)
        ->and(atTheRightOf([$saysRight['left'], $saysRight['right']], $room))->toBeTrue();

    takeTheLimitOfTheStackOut($page);

    expect(boxesOfTheContainers($page, all: true))->toBe($limited);

    $page->assertNoJavaScriptErrors();
})->with([
    'on a page, in the center, on a wide screen' => ['a page', HorizontalAlignment::Center, 1280],
    'on a page, at the right, on a phone' => ['a page', HorizontalAlignment::Right, 390],
    'in a display, in the center, on a phone' => ['a display', HorizontalAlignment::Center, 390],
    'in a display, at the right, on a wide screen' => ['a display', HorizontalAlignment::Right, 1280],
]);

it('draws a row and a stack in a cell of a table box by box as with the limit taken out, at any alignment: a cell is as wide as what it holds', function (string $container): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(ConfiguredCellTable::class)]);
    config()->set('layout-cell', static function (CellFactory $cell, Customer $customer, string $column) use ($container): array {
        $items = [
            $cell->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $cell->text($customer->name.' of the Acme Loom and Shuttle Company'),
            $cell->text(str_repeat('AcmeLoomAndShuttle', 4)),
        ];
        $placed = $container === 'a stack' ? $cell->stack($items) : $cell->row($items);

        return [match ($column) {
            'name' => $placed->horizontalAlignment(HorizontalAlignment::Center),
            'email' => $placed->horizontalAlignment(HorizontalAlignment::Right),
            default => $placed,
        }];
    });

    $page = openTheLayout('/layout/any', 390);
    until($page, 'document.querySelectorAll(".fi-ta-row .trama-container").length >= 3 && '.contentLoaded(), 'the rows of the table and their pictures');

    $limited = boxesOfTheContainers($page, all: true);
    $containers = containersAcross($page, '.fi-ta-row');

    expect(count($limited))->toBeGreaterThanOrEqual(6);

    // In a cell nothing is wider than its room, which is as wide as what it holds: no item of the three begins before it.
    foreach ($containers as $drawn) {
        foreach ($drawn['items'] as $item) {
            expect(within([$item['left'], $item['right']], [$drawn['left'], $drawn['right']]))->toBeTrue();
        }
    }

    takeTheLimitOfTheStackOut($page);

    expect(boxesOfTheContainers($page, all: true))->toBe($limited);

    $page->assertNoJavaScriptErrors();
})->with(['a stack', 'a row']);

it('places the items of a stack in a cell of a table by its horizontal alignment, a picture too', function (string $scheme): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(ConfiguredCellTable::class)]);
    config()->set('layout-cell', static function (CellFactory $cell, Customer $customer, string $column): array {
        // A picture over a text wider than it.
        $stack = $cell->stack([
            $cell->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $cell->text($customer->name.' of the Acme Loom and Shuttle Company'),
        ]);

        return [match ($column) {
            'name' => $stack->horizontalAlignment(HorizontalAlignment::Center),
            'email' => $stack->horizontalAlignment(HorizontalAlignment::Right),
            default => $stack,
        }];
    });

    $page = visit('/layout/any', ['colorScheme' => $scheme])
        ->resize(1280, 900)
        ->assertPathIs('/layout/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/layout/any');
    until($page, 'document.querySelectorAll(".fi-ta-row .trama-container").length >= 3 && '.contentLoaded(), 'the rows of the table and their pictures');

    // The three stacks of the first row: the room of each, its picture, and how its text is aligned.
    [$center, $right, $none] = (array) $page->script(<<<'JS'
        [...document.querySelector('.fi-ta-row').querySelectorAll('.trama-container')].map((stack) => {
            const box = stack.getBoundingClientRect()
            const picture = stack.querySelector('img').getBoundingClientRect()

            return { room: [box.left, box.right], picture: [picture.left, picture.right], textAlign: getComputedStyle(stack).textAlign }
        })
    JS);

    foreach ([$center, $right] as $stack) {
        // As wide as the text under the picture, which is wider than the picture.
        expect($stack['room'][1] - $stack['room'][0])->toBeGreaterThan($stack['picture'][1] - $stack['picture'][0] + 40);
    }

    // With no alignment a stack places nothing: its text begins at the left.
    expect(inTheMiddleOf($center['picture'], $center['room']))->toBeTrue()
        ->and($center['textAlign'])->toBe('center')
        ->and(atTheRightOf($right['picture'], $right['room']))->toBeTrue()
        ->and($right['textAlign'])->toBeIn(['end', 'right'])
        ->and($none['textAlign'])->toBeIn(['start', 'left']);

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);

it('keeps a table too wide for its stack within the stack on a narrow phone, scrolling inside itself, its first column in sight and its last one reached by the scroll', function (?HorizontalAlignment $alignment): void {
    config()->set('layout-blocks', static function ($block) use ($alignment): array {
        $stack = $block->stack([$block->table(CustomerTable::class), $block->text('Acme')]);

        return [$alignment === null ? $stack : $stack->horizontalAlignment($alignment)];
    });

    $page = openTheLayout('/layout/any', 320);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && document.querySelectorAll(".fi-ta-row").length > 0 && '.contentLoaded(), 'the stack and its table loaded');

    [$stack] = containersAcross($page);
    $room = [$stack['left'], $stack['right']];
    [$table, $text] = $stack['items'];

    // The table does not fit: its item takes the stack whole and no more, at any alignment.
    expect(takesWhole([$table['left'], $table['right']], $room))->toBeTrue();

    expectScrolledWithin(scrolledInsideTheFirstItem($page), $room);

    // The short text beside it is still placed by the stack.
    expect(match ($alignment) {
        null => atTheLeftOf($text['lines'][0], $room),
        HorizontalAlignment::Center => inTheMiddleOf($text['lines'][0], $room),
        default => atTheRightOf($text['lines'][0], $room),
    })->toBeTrue()
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['with no alignment' => [null], 'in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('never begins an item of a stack before the left edge of the stack, where nothing scrolls to it: a word longer than the room begins there, as with no alignment', function (string $place, HorizontalAlignment $alignment, int $width): void {
    // In a display the word is a text of the stack; on a page it stands in a grid, which says no width of its own.
    $word = static fn ($factory): mixed => $place === 'a display' ? $factory->text(aWordWiderThanAnyCell()) : $factory->grid([$factory->text(aWordWiderThanAnyCell())]);

    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->stack([$word($factory), $factory->text('Acme')]),
        $factory->stack([$word($factory), $factory->text('Acme')])->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 2 && '.contentLoaded(), 'the two stacks');

    [$plain, $aligned] = containersAcross($page);
    $room = [$aligned['left'], $aligned['right']];
    [$word, $short] = $aligned['items'];

    // The item of the word stays within the stack, never wider than in a stack with no alignment, and the word begins at its left edge.
    expect(within([$word['left'], $word['right']], $room))->toBeTrue()
        ->and($word['width'])->toBeLessThanOrEqual($plain['items'][0]['width'] + 1)
        // A text of a page is 70ch wide at most: where the stack is narrower than that, and in a display at any width, the item takes the stack whole.
        ->and($place === 'a page' && $width >= 640 ? $word['width'] > 400 : takesWhole([$word['left'], $word['right']], $room))->toBeTrue()
        ->and(abs($word['lines'][0][0] - $word['left']))->toBeLessThan(1.5)
        ->and($word['lines'][0][0])->toBeGreaterThanOrEqual($room[0] - 1)
        // The word itself is wider than the room: it is the item that is limited.
        ->and($word['lines'][0][1] - $word['lines'][0][0])->toBeGreaterThan($room[1] - $room[0] + 100)
        // The short text under it is still placed by the stack.
        ->and($alignment === HorizontalAlignment::Center ? inTheMiddleOf($short['lines'][0], $room) : atTheRightOf($short['lines'][0], $room))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(function (): array {
    $cases = [];

    foreach (['a page', 'a display'] as $place) {
        foreach (['in the center' => HorizontalAlignment::Center, 'at the right' => HorizontalAlignment::Right] as $name => $alignment) {
            foreach ([320, 390, 800, 1280] as $width) {
                $cases["on {$place}, {$name}, at {$width}"] = [$place, $alignment, $width];
            }
        }
    }

    return $cases;
});

it('keeps a text with its label within its stack, which the limit leaves out: a word longer than the room breaks, each of its lines inside', function (HorizontalAlignment $alignment, int $width): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->stack([$display->text(aWordWiderThanAnyCell())->label('Word'), $display->text('Acme')->label('Name')])->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && '.contentLoaded(), 'the stack');

    [$stack] = containersAcross($page);
    $room = [$stack['left'], $stack['right']];
    [$word, $short] = $stack['items'];

    expect(within([$word['left'], $word['right']], $room))->toBeTrue()
        // Its label and the lines the word breaks into.
        ->and(count($word['lines']))->toBeGreaterThan(3)
        // The short one is as wide as what it holds, placed by the stack.
        ->and($short['width'])->toBeLessThan(($room[1] - $room[0]) / 2)
        ->and($alignment === HorizontalAlignment::Center ? inTheMiddleOf([$short['left'], $short['right']], $room) : atTheRightOf([$short['left'], $short['right']], $room))->toBeTrue();

    foreach ($word['lines'] as $line) {
        expect(within($line, $room))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'in the center, on a narrow phone' => [HorizontalAlignment::Center, 320],
    'at the right, on a narrow phone' => [HorizontalAlignment::Right, 320],
    'in the center, on a wide screen' => [HorizontalAlignment::Center, 1280],
]);

it('limits an item to its stack under and over the screen the stack is aligned from, placing the short item only from that screen', function (int $width, string $fromMedium, string $untilLarge): void {
    $pair = static fn (DisplayFactory $display): array => [$display->text(aWordWiderThanAnyCell()), $display->text('Acme')];

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->stack($pair($display))->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
        $display->stack($pair($display))->horizontalAlignment(HorizontalAlignment::Right)->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 2 && '.contentLoaded(), 'the two stacks');

    $placed = static function (array $stack): string {
        $room = [$stack['left'], $stack['right']];
        [$wide, $short] = $stack['items'];

        // Whatever the screen says, the item wider than the stack takes it whole, its word beginning at its left edge.
        expect(takesWhole([$wide['left'], $wide['right']], $room))->toBeTrue()
            ->and(abs($wide['lines'][0][0] - $room[0]))->toBeLessThan(1.5);

        return match (true) {
            atTheLeftOf($short['lines'][0], $room) => 'left',
            inTheMiddleOf($short['lines'][0], $room) => 'center',
            atTheRightOf($short['lines'][0], $room) => 'right',
            default => 'nowhere known',
        };
    };

    $stacks = containersAcross($page);

    expect([$placed($stacks[0]), $placed($stacks[1])])->toBe([$fromMedium, $untilLarge]);

    $page->assertNoJavaScriptErrors();
})->with([
    'a phone' => [390, 'left', 'right'],
    'from Screen::Medium' => [800, 'center', 'right'],
    'from Screen::Large' => [1100, 'center', 'left'],
]);

it('limits the items of a row written from a screen while it is a stack, under that screen, and not from it, where it is a row', function (int $width, bool $row): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->row([$display->text(aWordWiderThanAnyCell()), $display->text('Acme')], from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && '.contentLoaded(), 'the row');

    [$container] = containersAcross($page);
    $room = [$container['left'], $container['right']];
    [$word] = $container['items'];

    expect($container['row'])->toBe($row)
        ->and($container['limits'])->toBe([$row ? 'none' : '100%'])
        // A stack or a row, the word begins at the left edge of its room.
        ->and(within([$word['left'], $word['right']], $room))->toBeTrue()
        ->and(abs($word['lines'][0][0] - $room[0]))->toBeLessThan(1.5);

    $page->assertNoJavaScriptErrors();
})->with(['a phone, a stack' => [390, false], 'from Screen::Medium, a row' => [800, true]]);

it('keeps the text and the list of a page at their measure in a stack and in a row on a wide screen: the limit gives way to it', function (HorizontalAlignment $alignment): void {
    $long = str_repeat('The shuttle jams on a long thread when the loom runs for hours. ', 6);

    config()->set('layout-blocks', static fn ($block): array => [
        $block->stack([$block->text($long), $block->list(['Acme', $long])]),
        $block->stack([$block->text($long), $block->list(['Acme', $long])])->horizontalAlignment($alignment),
    ]);

    $page = openTheLayout('/layout/any', 1280);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 2 && '.contentLoaded(), 'the two stacks');

    [$plain, $aligned] = containersAcross($page);
    $room = [$aligned['left'], $aligned['right']];

    foreach ($aligned['items'] as $position => $item) {
        // As wide as in a stack with no alignment, narrower than the stack, and placed by it.
        expect(abs($item['width'] - $plain['items'][$position]['width']))->toBeLessThan(1)
            ->and($item['width'])->toBeLessThan($room[1] - $room[0] - 100)
            ->and($alignment === HorizontalAlignment::Center ? inTheMiddleOf([$item['left'], $item['right']], $room) : atTheRightOf([$item['left'], $item['right']], $room))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
})->with(['in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('shrinks in a row a table too wide for a narrow phone, which scrolls inside itself, its first column in sight and its last one reached by the scroll', function (?HorizontalAlignment $alignment): void {
    config()->set('layout-blocks', static function ($block) use ($alignment): array {
        $row = $block->row([$block->table(CustomerTable::class), $block->text('Acme')]);

        return [$alignment === null ? $row : $row->horizontalAlignment($alignment)];
    });

    $page = openTheLayout('/layout/any', 320);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && document.querySelectorAll(".fi-ta-row").length > 0 && '.contentLoaded(), 'the row and its table loaded');

    [$row] = containersAcross($page);
    $room = [$row['left'], $row['right']];

    // The row gives no limit: its items shrink to share its room, and none begins before it.
    expect($row['row'])->toBeTrue()
        ->and(abs($row['items'][0]['left'] - $room[0]))->toBeLessThan(1.5);

    foreach ($row['items'] as $item) {
        expect(within([$item['left'], $item['right']], $room))->toBeTrue();
    }

    expectScrolledWithin(scrolledInsideTheFirstItem($page), $room);

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['with no alignment' => [null], 'in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('never begins in a row a word longer than the room before the left edge of the row: its item shrinks to the row', function (string $place, HorizontalAlignment $alignment, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->row([$factory->text(aWordWiderThanAnyCell())])->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && '.contentLoaded(), 'the row');

    [$row] = containersAcross($page);
    $room = [$row['left'], $row['right']];
    [$word] = $row['items'];

    expect($row['row'])->toBeTrue()
        ->and(within([$word['left'], $word['right']], $room))->toBeTrue()
        ->and(abs($word['lines'][0][0] - $word['left']))->toBeLessThan(1.5)
        ->and($word['lines'][0][1] - $word['lines'][0][0])->toBeGreaterThan($room[1] - $room[0] + 100);

    $page->assertNoJavaScriptErrors();
})->with([
    'on a page, in the center, on a narrow phone' => ['a page', HorizontalAlignment::Center, 320],
    'on a page, at the right, on a wide screen' => ['a page', HorizontalAlignment::Right, 1280],
    'in a display, in the center, on a wide screen' => ['a display', HorizontalAlignment::Center, 1280],
    'in a display, at the right, on a narrow phone' => ['a display', HorizontalAlignment::Right, 320],
]);

it('shrinks the texts of a row that together are wider than the row to share it, and puts on new lines the items of a row that wraps, none beginning before the row', function (string $place, HorizontalAlignment $alignment): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->row(array_map(static fn (int $number): mixed => $factory->text('The Acme Loom and Shuttle Company of the valley, '.$number), range(1, 8)))->horizontalAlignment($alignment),
        $factory->row(array_map(static fn (int $number): mixed => $factory->avatar(null, 'Acme Loom')->size(Size::ExtraLarge), range(1, 14)))->wrap()->horizontalAlignment($alignment),
    ], 320);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 2 && '.contentLoaded(), 'the two rows');

    [$texts, $avatars] = containersAcross($page);

    foreach ([$texts, $avatars] as $row) {
        expect($row['row'])->toBeTrue();

        foreach ($row['items'] as $item) {
            expect(within([$item['left'], $item['right']], [$row['left'], $row['right']]))->toBeTrue();
        }
    }

    expect($texts['items'])->toHaveCount(8)
        ->and($avatars['items'])->toHaveCount(14);

    $page->assertNoJavaScriptErrors();
})->with([
    'on a page, in the center' => ['a page', HorizontalAlignment::Center],
    'on a page, at the right' => ['a page', HorizontalAlignment::Right],
    'in a display, in the center' => ['a display', HorizontalAlignment::Center],
    'in a display, at the right' => ['a display', HorizontalAlignment::Right],
]);
