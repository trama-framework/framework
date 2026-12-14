<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Layout\LayoutPanel;

/*
 * An item that says its own horizontal alignment, in a real browser: it
 * stands at that side of its cell in a grid and in a section, and of the
 * stack in a stack, whatever its container says, as wide as what it holds,
 * and its lines too. An item that says none follows its container, as a
 * picture always does. In a row nothing changes: the alignment of a row is
 * of the group along the line.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/**
 * The box of each item of every row and stack of the page, from the left
 * and the top of its container, with its size: a list for each container,
 * in the order of the document.
 *
 * @return list<list<array{0: float, 1: float, 2: float, 3: float}>>
 */
function itemsInTheirContainers(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content .trama-container')].map((container) => {
            const room = container.getBoundingClientRect()
            const round = (number) => Math.round(number * 100) / 100

            return [...container.children].map((item) => { const box = item.getBoundingClientRect(); return [round(box.left - room.left), round(box.top - room.top), round(box.width), round(box.height)] })
        })
    JS);
}

it('places in a grid in the center a picture in the center of its column and a name that says Left at the left edge of its two columns, at the right of the picture', function (string $place, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        columnsIn($factory, [
            $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $factory->text('Acme Loom')->span(2)->horizontalAlignment(HorizontalAlignment::Left),
        ])->columns(3)->horizontalAlignment(HorizontalAlignment::Center),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-grid").length === 1 && '.contentLoaded(), 'the grid and its picture');

    [$grid] = gridsAcross($page, '.fi-page-content');
    [$picture, $name] = $grid['items'];
    $two = [$grid['tracks'][1][0], $grid['tracks'][2][1]];

    $column = $grid['tracks'][0];

    expect($grid['justifyItems'])->toBe('center')
        // The picture says nothing, and cannot: the grid places it, in the middle of its column and never wider than it.
        ->and(within($picture['picture'], $column))->toBeTrue()
        ->and(abs(($picture['picture'][0] - $column[0]) - ($column[1] - $picture['picture'][1])))->toBeLessThan(2)
        // The name begins where its two columns begin, at the right of the picture, and its line with it.
        ->and(atTheLeftOf([$name['left'], $name['right']], $two))->toBeTrue()
        ->and(atTheLeftOf($name['lines'][0], $two))->toBeTrue()
        ->and($name['lines'][0][0])->toBeGreaterThanOrEqual($picture['picture'][1]);

    // On a wide screen the picture has room to spare at each side of its column.
    if ($width >= 1280) {
        expect(inTheMiddleOf($picture['picture'], $column))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a wide screen' => ['a display', 1280],
    'in a display, on a narrow phone' => ['a display', 320],
    'on a page, on a wide screen' => ['a page', 1280],
    'on a page, on a narrow phone' => ['a page', 320],
]);

it('places an item of a grid at the side it says, whatever the grid says, and one that says none where the grid says', function (string $place, ?HorizontalAlignment $ofTheGrid, HorizontalAlignment $own): void {
    $page = onAPageOrInADisplay($place, static function ($factory) use ($ofTheGrid, $own): array {
        $grid = columnsIn($factory, [$factory->text('Says its own')->horizontalAlignment($own), $factory->text('Says none')])->columns(2);

        return [$ofTheGrid === null ? $grid : $grid->horizontalAlignment($ofTheGrid)];
    }, 1280);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-grid").length === 1 && '.contentLoaded(), 'the grid');

    [$grid] = gridsAcross($page, '.fi-page-content');
    [$said, $none] = $grid['items'];

    expect(atTheSideOf($own, [$said['left'], $said['right']], $grid['tracks'][0]))->toBeTrue()
        ->and(atTheSideOf($own, $said['lines'][0], $grid['tracks'][0]))->toBeTrue()
        ->and(atTheSideOf($ofTheGrid ?? HorizontalAlignment::Left, $none['lines'][0], $grid['tracks'][1]))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, Right in a grid in the center' => ['a display', HorizontalAlignment::Center, HorizontalAlignment::Right],
    'in a display, Center in a grid at the right' => ['a display', HorizontalAlignment::Right, HorizontalAlignment::Center],
    'in a display, Left in a grid at the right' => ['a display', HorizontalAlignment::Right, HorizontalAlignment::Left],
    'in a display, Right in a grid that says none' => ['a display', null, HorizontalAlignment::Right],
    'on a page, Right in a grid in the center' => ['a page', HorizontalAlignment::Center, HorizontalAlignment::Right],
    'on a page, Left in a grid at the right' => ['a page', HorizontalAlignment::Right, HorizontalAlignment::Left],
    'on a page, Center in a grid that says none' => ['a page', null, HorizontalAlignment::Center],
]);

it('places in a stack in the center a text that says Left at its left and one that says Right at its right, a text that says none and a picture in the center', function (string $place, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->stack([
            $factory->text('Says Left')->horizontalAlignment(HorizontalAlignment::Left),
            $factory->text('Says Right')->horizontalAlignment(HorizontalAlignment::Right),
            $factory->text('Says none'),
            $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
        ])->horizontalAlignment(HorizontalAlignment::Center),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 1 && '.contentLoaded(), 'the stack and its picture');

    [$stack] = containersAcross($page);
    $room = [$stack['left'], $stack['right']];
    [$left, $right, $none, $picture] = $stack['items'];

    expect(atTheLeftOf([$left['left'], $left['right']], $room))->toBeTrue()
        ->and(atTheLeftOf($left['lines'][0], $room))->toBeTrue()
        ->and(atTheRightOf([$right['left'], $right['right']], $room))->toBeTrue()
        ->and(atTheRightOf($right['lines'][0], $room))->toBeTrue()
        // What says none follows the stack: as wide as what it holds, in the center.
        ->and(inTheMiddleOf([$none['left'], $none['right']], $room))->toBeTrue()
        ->and(inTheMiddleOf($none['lines'][0], $room))->toBeTrue()
        ->and(inTheMiddleOf([$picture['left'], $picture['right']], $room))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a wide screen' => ['a display', 1280],
    'in a display, on a narrow phone' => ['a display', 320],
    'on a page, on a wide screen' => ['a page', 1280],
    'on a page, on a narrow phone' => ['a page', 320],
]);

it('places at its side in a stack and in a grid of a display a text with its label, code and keys and values that say their own alignment', function (string $container): void {
    $page = aDisplayOfGrids(static function (DisplayFactory $display) use ($container): array {
        $items = [
            $display->text('Acme Loom')->horizontalAlignment(HorizontalAlignment::Right)->label('Name'),
            $display->code('make check')->horizontalAlignment(HorizontalAlignment::Right),
            $display->keyValues(['loom' => 'north'])->horizontalAlignment(HorizontalAlignment::Right),
            $display->text('Says none')->label('Other'),
        ];

        return [($container === 'a stack' ? $display->stack($items) : $display->section($items))->horizontalAlignment(HorizontalAlignment::Center)];
    });
    until($page, 'document.querySelectorAll(".fi-page-content '.($container === 'a stack' ? '.trama-container' : '.trama-grid').'").length === 1 && '.contentLoaded(), 'the container');

    $drawn = $container === 'a stack' ? containersAcross($page)[0] : gridsAcross($page, '.fi-page-content')[0];
    $room = [$drawn['left'], $drawn['right']];
    [$text, $code, $keys, $none] = $drawn['items'];

    // Each is as wide as what it holds and ends where its room ends, and the last of its lines with it: code, inside its box.
    foreach ([[$text, 1.5], [$code, 20], [$keys, 1.5]] as [$item, $inside]) {
        $line = $item['lines'][count($item['lines']) - 1];

        expect(atTheRightOf([$item['left'], $item['right']], $room))->toBeTrue()
            ->and($room[1] - $line[1])->toBeLessThan($inside)
            ->and($room[1] - $line[1])->toBeGreaterThanOrEqual(-0.5);
    }

    // The label of the text stands with it, at the right; a text that says none is in the center with its label.
    expect($text['lines'][0][0])->toBeGreaterThanOrEqual($text['left'] - 0.5)
        ->and(inTheMiddleOf($none['lines'][0], $room))->toBeTrue()
        ->and(inTheMiddleOf($none['lines'][1], $room))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['a stack', 'a grid']);

it('follows its container under the screen an item says its own alignment from, and stands at its side from that screen', function (string $place, int $width, bool $said): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        columnsIn($factory, [$factory->text('In a grid')->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Medium)])->horizontalAlignment(HorizontalAlignment::Center),
        $factory->stack([$factory->text('In a stack')->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Medium)])->horizontalAlignment(HorizontalAlignment::Center),
        $factory->section([$factory->text('In a section')->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Medium)])->horizontalAlignment(HorizontalAlignment::Center),
    ], $width);
    // The grid, which in a display is a section with its columns, and the body of the section, which is a grid too.
    until($page, 'document.querySelectorAll(".fi-page-content .trama-grid").length === 2 && document.querySelectorAll(".fi-page-content .trama-container").length === 1 && '.contentLoaded(), 'the grid, the stack and the section');

    [$grid] = gridsAcross($page, '.fi-page-content');
    [$stack] = containersAcross($page);
    $sections = sectionsAcross($page);
    $section = $sections[count($sections) - 1];

    foreach ([[$grid, HorizontalAlignment::Right], [$stack, HorizontalAlignment::Left], [$section, HorizontalAlignment::Right]] as [$container, $own]) {
        $room = [$container['left'], $container['right']];
        [$item] = $container['items'];

        if ($said) {
            expect(atTheSideOf($own, [$item['left'], $item['right']], $room))->toBeTrue()
                ->and(atTheSideOf($own, $item['lines'][0], $room))->toBeTrue();
        } else {
            expect(inTheMiddleOf([$item['left'], $item['right']], $room))->toBeTrue()
                ->and(inTheMiddleOf($item['lines'][0], $room))->toBeTrue();
        }
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a phone, under Screen::Medium' => ['a display', 390, false],
    'in a display, from Screen::Medium' => ['a display', 800, true],
    'on a page, on a phone, under Screen::Medium' => ['a page', 390, false],
    'on a page, from Screen::Medium' => ['a page', 800, true],
]);

it('places in a section in the center a text that says Left at the left of the body, beside a picture and a text that follow the section', function (string $place, int $width): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->section([
            $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
            $factory->text('Says Left')->horizontalAlignment(HorizontalAlignment::Left),
            $factory->text('Says none'),
        ])->horizontalAlignment(HorizontalAlignment::Center),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-section-content").length === 1 && '.contentLoaded(), 'the section and its picture');

    [$section] = sectionsAcross($page);
    $body = [$section['left'], $section['right']];
    [$picture, $said, $none] = $section['items'];

    expect(inTheMiddleOf($picture['picture'], $body))->toBeTrue()
        ->and(atTheLeftOf([$said['left'], $said['right']], $body))->toBeTrue()
        ->and(atTheLeftOf($said['lines'][0], $body))->toBeTrue()
        ->and(inTheMiddleOf($none['lines'][0], $body))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a wide screen' => ['a display', 1280],
    'on a page, on a wide screen' => ['a page', 1280],
    'on a page, on a narrow phone' => ['a page', 320],
]);

it('draws a row whose item says its own alignment box by box as the same row whose item says none: a row places its items, whatever one says', function (string $place, int $width): void {
    $row = static fn ($factory, bool $own) => $factory->row([
        $factory->image(GalleryPictures::LOGO, 'Acme')->size(Size::Large),
        $own ? $factory->text('Acme Loom')->horizontalAlignment(HorizontalAlignment::Left) : $factory->text('Acme Loom'),
        $own ? $factory->text('of the valley')->horizontalAlignment(HorizontalAlignment::Right) : $factory->text('of the valley'),
    ]);

    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $row($factory, true)->horizontalAlignment(HorizontalAlignment::Center),
        $row($factory, false)->horizontalAlignment(HorizontalAlignment::Center),
        $row($factory, true),
        $row($factory, false),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 4 && '.contentLoaded(), 'the four rows and their pictures');

    [$saidInTheCenter, $noneInTheCenter, $said, $none] = itemsInTheirContainers($page);
    [$centered] = containersAcross($page);

    expect($centered['row'])->toBeTrue()
        ->and($saidInTheCenter)->toBe($noneInTheCenter)
        ->and($said)->toBe($none)
        // The picture is taller than a text: a text that says Right stays at the top of the row, where the row places it.
        ->and($saidInTheCenter[2][3])->toBeLessThan($saidInTheCenter[0][3] - 10)
        ->and($saidInTheCenter[2][1])->toBeLessThan(1);

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a wide screen' => ['a display', 1280],
    'on a page, on a wide screen' => ['a page', 1280],
    'in a display, on a narrow phone' => ['a display', 320],
]);

it('places an item at the side it says while a row written from a screen is a stack, and as the row places it from that screen', function (int $width, bool $row): void {
    $written = static fn (DisplayFactory $display, bool $own) => $display->row([
        $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
        $own ? $display->text('Acme Loom')->horizontalAlignment(HorizontalAlignment::Left)->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Large) : $display->text('Acme Loom'),
    ], from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center);

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [$written($display, true), $written($display, false)], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-container").length === 2 && '.contentLoaded(), 'the two rows and their pictures');

    [$said, $none] = containersAcross($page);
    $room = [$said['left'], $said['right']];
    [$boxesSaid, $boxesNone] = itemsInTheirContainers($page);

    expect($said['row'])->toBe($row);

    if ($row) {
        // A row from here up: as the one whose text says none, also over the wider screen the text says Right from.
        expect($boxesSaid)->toBe($boxesNone);
    } else {
        expect(atTheLeftOf([$said['items'][1]['left'], $said['items'][1]['right']], $room))->toBeTrue()
            ->and(atTheLeftOf($said['items'][1]['lines'][0], $room))->toBeTrue()
            ->and(inTheMiddleOf($none['items'][1]['lines'][0], [$none['left'], $none['right']]))->toBeTrue();
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'a phone, a stack' => [390, false],
    'from Screen::Medium, a row' => [800, true],
    'from Screen::Large, where the text says Right, still a row' => [1100, true],
]);

it('keeps an item that says its own alignment within its cell and within its stack: a word longer than the room begins at its left edge, as with no alignment', function (string $container, HorizontalAlignment $own, int $width): void {
    $page = aDisplayOfGrids(static function (DisplayFactory $display) use ($container, $own): array {
        $items = [$display->text(aWordWiderThanAnyCell())->horizontalAlignment($own), $display->text('Acme')];

        return [($container === 'a stack' ? $display->stack($items) : $display->section($items)->columns(2))->horizontalAlignment(HorizontalAlignment::Center)];
    }, $width);
    until($page, 'document.querySelectorAll(".fi-page-content '.($container === 'a stack' ? '.trama-container' : '.trama-grid').'").length === 1 && '.contentLoaded(), 'the container');

    $drawn = $container === 'a stack' ? containersAcross($page)[0] : gridsAcross($page, '.fi-page-content')[0];
    $room = $container === 'a stack' ? [$drawn['left'], $drawn['right']] : $drawn['tracks'][0];
    [$long] = $drawn['items'];

    // The item is as wide as its room and no wider; nothing of the word is at the left of it, where no scroll reaches.
    expect(takesWhole([$long['left'], $long['right']], $room))->toBeTrue()
        ->and($long['lines'][0][0])->toBeGreaterThanOrEqual($room[0] - 1)
        ->and($long['lines'][0][1])->toBeGreaterThan($room[1]);

    $page->assertNoJavaScriptErrors();
})->with([
    'a stack, Right, on a narrow phone' => ['a stack', HorizontalAlignment::Right, 320],
    'a stack, Left, on a wide screen' => ['a stack', HorizontalAlignment::Left, 1280],
    'a grid, Right, on a narrow phone' => ['a grid', HorizontalAlignment::Right, 320],
    'a grid, Center, on a wide screen' => ['a grid', HorizontalAlignment::Center, 1280],
]);

it('keeps the measure of a text of a page that says its own alignment, and places it at the side it says of its room and not of the measure', function (string $container, HorizontalAlignment $own): void {
    $long = 'Weaves the cloth of the whole valley since 1890, on looms that keep the warp tight on long runs, and ships it to every city on the coast, by rail in the winter and by sea when the weather allows, in bales that keep it dry for weeks.';

    config()->set('layout-blocks', static function ($block) use ($container, $own, $long): array {
        $items = [$block->text($long)->horizontalAlignment($own), $block->text($long)];

        return [match ($container) {
            'a stack' => $block->stack($items),
            'a grid' => $block->grid($items),
            default => $block->section($items),
        }];
    });

    $page = openTheLayout('/layout/any', 1280);
    $selector = ['a stack' => '.trama-container', 'a grid' => '.trama-grid', 'a section' => '.trama-section-content'][$container];
    until($page, 'document.querySelectorAll(".fi-page-content '.$selector.'").length === 1 && '.contentLoaded(), 'the container');

    $drawn = match ($container) {
        'a stack' => containersAcross($page)[0],
        'a grid' => gridsAcross($page, '.fi-page-content')[0],
        default => sectionsAcross($page)[0],
    };
    $room = [$drawn['left'], $drawn['right']];
    [$said, $plain] = $drawn['items'];
    $measure = max(array_map(static fn (array $line): float => $line[1] - $line[0], $plain['lines']));
    $widest = max(array_map(static fn (array $line): float => $line[1] - $line[0], $said['lines']));

    // The room is wider than the measure: the lines of the text that says none end well before it.
    expect($room[1] - $room[0])->toBeGreaterThan($measure + 200)
        ->and(count($said['lines']))->toBe(count($plain['lines']))
        ->and($widest)->toBeLessThanOrEqual($measure + 1);

    // The text is as wide as its measure, at its side of the room, and each of its lines at that side of the text.
    expect(atTheSideOf($own, [$said['left'], $said['right']], $room))->toBeTrue()
        ->and($said['width'])->toBeGreaterThanOrEqual($widest - 0.5)
        ->and($said['width'])->toBeLessThan($measure + 40);

    foreach ($said['lines'] as $position => $line) {
        expect(match ($own) {
            HorizontalAlignment::Right => abs($room[1] - $line[1]) < 1.5,
            HorizontalAlignment::Center => abs(($line[0] - $room[0]) - ($room[1] - $line[1])) < 2,
            HorizontalAlignment::Left => abs($line[0] - $room[0]) < 1.5,
        })->toBeTrue("Line {$position} is not at its side.");
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'a stack, Right' => ['a stack', HorizontalAlignment::Right],
    'a stack, Center' => ['a stack', HorizontalAlignment::Center],
    'a grid, Right' => ['a grid', HorizontalAlignment::Right],
    'a section, Right' => ['a section', HorizontalAlignment::Right],
    'a section, Left' => ['a section', HorizontalAlignment::Left],
]);
