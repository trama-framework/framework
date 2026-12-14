<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * Where the items of a section stand across its body, in a real browser: a
 * section places each of them by its horizontal alignment, as a grid of one
 * column does. At the center or at the right an item is as wide as what it
 * holds and never wider than the body; at the left, or with no alignment
 * written, it fills the body and draws as it did before a section placed
 * anything.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/**
 * The body of every section of the page, in the order of the document: the
 * room it gives its items, inside its padding, how it places them as
 * computed, and each item with its box, its picture and each line of its
 * text.
 *
 * @return list<array{left: float, right: float, justifyItems: string, textAlign: string, items: list<array{left: float, right: float, width: float, picture: ?array{0: float, 1: float}, lines: list<array{0: float, 1: float}>}>}>
 */
function sectionsAcross(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content .trama-section-content')].map((body) => {
            const style = getComputedStyle(body)
            const box = body.getBoundingClientRect()

            return {
                left: box.left + parseFloat(style.paddingLeft),
                right: box.right - parseFloat(style.paddingRight),
                justifyItems: style.justifyItems,
                textAlign: style.textAlign,
                items: [...body.children].map((item) => {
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
                        width: place.width,
                        picture: picture ? [picture.left, picture.right] : null,
                        lines: tops.map((top) => { const same = rects.filter((rect) => Math.round(rect.top) === top); return [Math.min(...same.map((rect) => rect.left)), Math.max(...same.map((rect) => rect.right))] }),
                    }
                }),
            }
        })
    JS);
}

/**
 * The box of every element of every section of the page, a line for each,
 * in the order of the document.
 *
 * @return list<string>
 */
function boxesOfTheSections(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        (() => {
            const round = (number) => Math.round(number * 100) / 100

            return [...document.querySelectorAll('.fi-page-content .trama-section')].flatMap((section, position) => [section, ...section.querySelectorAll('*')].map((element) => {
                const box = element.getBoundingClientRect()

                return [position, element.tagName, element.className?.baseVal ?? element.className, round(box.left), round(box.top), round(box.width), round(box.height)].join(' ')
            }))
        })()
    JS);
}

/** Whether a box stands at the side an alignment says of a room, with room to spare at the other. */
function atTheSideOf(HorizontalAlignment $alignment, array $box, array $room): bool
{
    return match ($alignment) {
        HorizontalAlignment::Left => atTheLeftOf($box, $room),
        HorizontalAlignment::Center => inTheMiddleOf($box, $room),
        HorizontalAlignment::Right => atTheRightOf($box, $room),
    };
}

it('places each item of a section across its body by the horizontal alignment of the section, a picture and a text as wide as what they hold', function (string $place, HorizontalAlignment $alignment, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->section([
            $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $factory->text('Acme Loom'),
            $factory->text('Weaves the cloth of the whole valley since 1890, on looms that keep the warp tight on long runs, and ships it to every city on the coast, by rail in the winter and by sea when the weather allows, in bales that keep it dry for weeks.'),
        ])->horizontalAlignment($alignment),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-section-content").length === 1 && '.contentLoaded(), 'the section and its picture');

    [$section] = sectionsAcross($page);
    $body = [$section['left'], $section['right']];
    [$picture, $short, $long] = $section['items'];

    expect($section['justifyItems'])->toBe($alignment === HorizontalAlignment::Center ? 'center' : 'end')
        // A picture has no alignment of its own: the section places it.
        ->and(atTheSideOf($alignment, $picture['picture'], $body))->toBeTrue()
        // The short text is as wide as its words, at that side.
        ->and(atTheSideOf($alignment, [$short['left'], $short['right']], $body))->toBeTrue()
        ->and(atTheSideOf($alignment, $short['lines'][0], $body))->toBeTrue()
        ->and($short['width'])->toBeLessThan($short['lines'][0][1] - $short['lines'][0][0] + 2)
        // The long one breaks in lines inside the body, never wider than it.
        ->and(within([$long['left'], $long['right']], $body))->toBeTrue()
        ->and(count($long['lines']))->toBeGreaterThan(1);

    foreach ($long['lines'] as $line) {
        expect(within($line, $body))->toBeTrue();
    }

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'on a page, in the center, on a wide screen' => ['a page', HorizontalAlignment::Center, 1280],
    'on a page, at the right, on a narrow phone' => ['a page', HorizontalAlignment::Right, 320],
    'on a page, at the right, on a wide screen' => ['a page', HorizontalAlignment::Right, 1280],
    'in a display, in the center, on a narrow phone' => ['a display', HorizontalAlignment::Center, 320],
    'in a display, in the center, on a wide screen' => ['a display', HorizontalAlignment::Center, 1280],
    'in a display, at the right, on a wide screen' => ['a display', HorizontalAlignment::Right, 1280],
]);

it('places a table of a section as wide as what it holds on a wide screen, in a flush section too', function (bool $flush, HorizontalAlignment $alignment): void {
    config()->set('layout-blocks', static function ($block) use ($flush, $alignment): array {
        $section = $block->section([$block->table(CustomerTable::class)])->title('Customers')->horizontalAlignment($alignment)->withPage();

        return [$flush ? $section->flush() : $section];
    });

    $page = openTheLayout('/layout/any', 1280);
    until($page, 'document.querySelectorAll(".fi-ta-row").length > 0 && '.contentLoaded(), 'the rows of the table');

    [$section] = sectionsAcross($page);
    [$table] = $section['items'];
    $body = [$section['left'], $section['right']];

    expect(atTheSideOf($alignment, [$table['left'], $table['right']], $body))->toBeTrue()
        ->and($table['width'])->toBeGreaterThan(200)
        ->and($table['width'])->toBeLessThan(($body[1] - $body[0]) / 2)
        // Flush, the body goes from edge to edge of the section.
        ->and($page->script('(() => { const body = document.querySelector(".trama-section-content"); return parseFloat(getComputedStyle(body).paddingLeft) })()'))->toBe($flush ? 0 : 24);

    $page->assertNoJavaScriptErrors();
})->with([
    'in the center' => [false, HorizontalAlignment::Center],
    'at the right' => [false, HorizontalAlignment::Right],
    'flush, in the center' => [true, HorizontalAlignment::Center],
    'flush, at the right' => [true, HorizontalAlignment::Right],
]);

it('keeps a table too wide for the body of an aligned section within it on a narrow phone, scrolling inside itself, its first column in sight and its last one reached by the scroll', function (bool $flush, ?HorizontalAlignment $alignment): void {
    config()->set('layout-blocks', static function ($block) use ($flush, $alignment): array {
        $section = $block->section([$block->table(CustomerTable::class)])->withPage();
        $section = $alignment === null ? $section : $section->horizontalAlignment($alignment);

        return [$flush ? $section->flush() : $section];
    });

    $page = openTheLayout('/layout/any', 320);
    until($page, 'document.querySelectorAll(".fi-ta-row").length > 0 && '.contentLoaded(), 'the rows of the table');

    [$section] = sectionsAcross($page);
    [$table] = $section['items'];
    $body = [$section['left'], $section['right']];

    expect(within([$table['left'], $table['right']], $body))->toBeTrue()
        ->and($table['left'])->toBeGreaterThanOrEqual(0);

    expectScrolledWithin(scrolledInsideTheFirstItem($page, '.fi-page-content .trama-section-content > *'), $body);

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'with no alignment' => [false, null],
    'in the center' => [false, HorizontalAlignment::Center],
    'at the right' => [false, HorizontalAlignment::Right],
    'flush, in the center' => [true, HorizontalAlignment::Center],
    'flush, at the right' => [true, HorizontalAlignment::Right],
]);

it('draws a section at the left as one with no alignment, each item filling the body, and both box by box as with the limit of their items taken out', function (int $width, bool $flush): void {
    // Flush, a section holds blocks with a frame of their own: a table alone.
    $items = static fn ($block): array => $flush ? [$block->table(CustomerTable::class)] : [
        $block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
        $block->text('Acme Loom'),
        $block->text(str_repeat('AcmeLoomAndShuttle', 6)),
        $block->table(CustomerTable::class),
        $block->stack([$block->text('In a stack')]),
    ];
    config()->set('layout-blocks', static function ($block) use ($items, $flush): array {
        $none = $block->section($items($block))->withPage();
        $written = $block->section($items($block))->horizontalAlignment(HorizontalAlignment::Left)->withPage();

        return $flush ? [$none->flush(), $written->flush()] : [$none, $written];
    });

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-section").length === 2 && document.querySelectorAll(".fi-ta").length === 2 && [...document.querySelectorAll(".fi-ta")].every((table) => table.querySelectorAll(".fi-ta-row").length > 0) && '.contentLoaded(), 'the two sections and their tables');

    [$none, $written] = sectionsAcross($page);
    $body = [$none['left'], $none['right']];

    // With none written a section places nothing; at the left it says so, and draws the same.
    expect($none['justifyItems'])->toBe('normal')->and($written['justifyItems'])->toBe('normal')
        ->and($written['textAlign'])->toBe('start')
        ->and([$written['left'], $written['right']])->toBe($body)
        ->and(count($written['items']))->toBe(count($none['items']));

    foreach ($none['items'] as $position => $item) {
        expect($written['items'][$position]['left'])->toBe($item['left'])
            ->and($written['items'][$position]['right'])->toBe($item['right'])
            ->and($written['items'][$position]['lines'])->toBe($item['lines']);
    }

    // A table and a stack fill the body; the text of a page keeps its measure, and begins where the body does.
    foreach ($flush ? [0] : [3, 4] as $position) {
        expect(takesWhole([$none['items'][$position]['left'], $none['items'][$position]['right']], $body))->toBeTrue();
    }

    if (! $flush) {
        expect(abs($none['items'][1]['left'] - $body[0]))->toBeLessThan(1.5);
    }

    $limited = boxesOfTheSections($page);

    expect(count($limited))->toBeGreaterThan(100);

    $page->script('(() => { const style = document.createElement("style"); style.textContent = ".trama-section-content > .trama-grid-item { max-width: none }"; document.head.append(style); return true })()');

    // The item of a section is the item of a grid: the limit is the one of that item.
    expect($page->script('[...new Set([...document.querySelectorAll(".trama-section-content > .trama-grid-item")].map((item) => getComputedStyle(item).maxWidth))]'))->toBe(['none'])
        ->and(boxesOfTheSections($page))->toBe($limited);

    $page->assertNoJavaScriptErrors();
})->with([
    'a wide screen' => [1280, false],
    'a narrow phone' => [320, false],
    'flush, a wide screen' => [1280, true],
    'flush, a narrow phone' => [320, true],
]);

it('places the items of a section from the screen its alignment is written from, and fills its body under it', function (int $width, bool $placed): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->stack([$block->text('Acme Loom')])])->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-section-content").length === 1 && '.contentLoaded(), 'the section');

    [$section] = sectionsAcross($page);
    [$stack] = $section['items'];
    $body = [$section['left'], $section['right']];

    if ($placed) {
        expect(inTheMiddleOf([$stack['left'], $stack['right']], $body))->toBeTrue()
            ->and(inTheMiddleOf($stack['lines'][0], $body))->toBeTrue();
    } else {
        expect(takesWhole([$stack['left'], $stack['right']], $body))->toBeTrue()
            ->and(atTheLeftOf($stack['lines'][0], $body))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
})->with(['a phone, under Screen::Medium' => [390, false], 'from Screen::Medium' => [800, true]]);
