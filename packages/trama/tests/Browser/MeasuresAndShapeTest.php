<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Layout\LayoutPanel;

/*
 * The measures an image and an avatar say as CSS writes a length, and their
 * shape, in a real browser: the box each one has. The picture of these
 * tests is three times as wide as it is tall. 1rem is 16px.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
});

/**
 * Every image of the page, in the order of the document: its width and its
 * height, the width of what holds it, how it fits its box and the radius of
 * its corners.
 *
 * @return list<array{width: float, height: float, room: float, fit: string, radius: string}>
 */
function imagesMeasured(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content img.trama-picture')].map((picture) => {
            const box = picture.getBoundingClientRect()
            const style = getComputedStyle(picture)
            const round = (number) => Math.round(number * 100) / 100

            return { width: round(box.width), height: round(box.height), room: round(picture.parentElement.getBoundingClientRect().width), fit: style.objectFit, radius: style.borderTopLeftRadius }
        })
    JS);
}

/**
 * Every avatar of the page, in the order of the document: its width and its
 * height, the width of what holds it, the size of the letters of its
 * initials, the radius of its corners, and whether its picture fills it.
 *
 * @return list<array{width: float, height: float, room: float, letters: ?float, radius: string, filled: ?bool}>
 */
function avatarsMeasured(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content .trama-avatar')].map((avatar) => {
            const box = avatar.getBoundingClientRect()
            const initials = avatar.querySelector('.trama-avatar-initials')
            const picture = avatar.querySelector('img')?.getBoundingClientRect()
            const round = (number) => Math.round(number * 100) / 100

            return {
                width: round(box.width),
                height: round(box.height),
                room: round(avatar.closest('.trama-display-piece').getBoundingClientRect().width),
                letters: initials === null ? null : round(parseFloat(getComputedStyle(initials).fontSize)),
                radius: getComputedStyle(avatar).borderTopLeftRadius,
                filled: picture === undefined ? null : Math.abs(picture.width - box.width) < 0.5 && Math.abs(picture.height - box.height) < 0.5,
            }
        })
    JS);
}

it('gives an image the measures it says: one keeps its proportion, both fill the box and cut, a measure wins over the size for its side, and each holds from its screen', function (int $screen): void {
    $wide = $screen >= 1024;
    $image = static fn (DisplayFactory $display) => $display->image(GalleryPictures::LOGO, 'Acme');

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $image($display)->width('100%'),
        $image($display)->width('8rem')->height('8rem')->shape(Shape::Circle),
        $image($display)->size(Size::Large)->width('100%'),
        $image($display)->height('4rem'),
        $image($display)->width('6rem')->width('12rem', from: Screen::Large),
        // No height said: the one of the place under the screen of its width, and the one of its proportion from it.
        $image($display)->width('12rem', from: Screen::Large),
        $image($display)->size(Size::Large)->height('3rem', from: Screen::Medium)->size(Size::ExtraLarge, from: Screen::Large),
        $image($display),
        $image($display)->shape(Shape::Square),
        $image($display)->shape(Shape::Rounded),
        $image($display)->shape(Shape::None),
    ], $screen);
    until($page, 'document.querySelectorAll(".fi-page-content img.trama-picture").length === 11 && '.contentLoaded(), 'the eleven pictures');

    [$whole, $box, $sized, $tall, $byScreen, $fromAScreen, $heightFromAScreen, $plain, $square, $rounded, $none] = imagesMeasured($page);

    // As wide as what holds it, and as tall as its proportion asks.
    expect(abs($whole['width'] - $whole['room']))->toBeLessThan(0.5)
        ->and(abs($whole['height'] - $whole['width'] / 3))->toBeLessThan(0.5)
        // Both measures: that box, the picture cut and not stretched, and a circle.
        ->and([$box['width'], $box['height'], $box['fit'], $box['radius']])->toBe([128, 128, 'cover', '9999px'])
        // The height of Large, 8rem, and the whole width: cut too.
        ->and(abs($sized['width'] - $sized['room']))->toBeLessThan(0.5)
        ->and([$sized['height'], $sized['fit']])->toBe([128, 'cover'])
        // A height alone: its proportion gives the width.
        ->and([$tall['width'], $tall['height']])->toBe([192, 64])
        ->and([$byScreen['width'], $byScreen['height']])->toBe($wide ? [192, 64] : [96, 32])
        ->and([$fromAScreen['width'], $fromAScreen['height']])->toBe($wide ? [192, 64] : [96, 32])
        // The height written wins from its screen up, over the size of a wider screen too; under it, the size.
        ->and($heightFromAScreen['height'])->toBe($wide ? 48 : 128)
        // With no measure, as before; its corners are those of Rounded, and Square and None have none.
        ->and([$plain['width'], $plain['height'], $plain['fit']])->toBe([96, 32, 'contain'])
        ->and($plain['radius'])->toBe($rounded['radius'])->not->toBe('0px')
        ->and([$square['radius'], $none['radius']])->toBe(['0px', '0px'])
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['on a wide screen' => 1280, 'on a phone' => 390]);

it('keeps a measure written with more than its value to that one measure: nothing after it reaches the page, and a parenthesis left open does not take the height with it', function (): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->image(GalleryPictures::LOGO, 'Acme')->width('6rem; height: 6rem; border: 8px solid red'),
        $display->image(GalleryPictures::LOGO, 'Acme')->width('calc(2rem + 4rem')->height('4rem'),
        $display->image(GalleryPictures::LOGO, 'Acme')->width('6rem" onload="document.body.dataset.broken = 1')->height('4rem'),
        $display->avatar(null, 'Ada Lovelace')->width('6rem; border-radius: 0; height: 1rem'),
    ]);
    until($page, 'document.querySelectorAll(".fi-page-content img.trama-picture").length === 3 && '.contentLoaded(), 'the three pictures');

    [$second, $open, $quoted] = imagesMeasured($page);
    [$avatar] = avatarsMeasured($page);

    // The width alone: the height of its proportion, and no border.
    expect([$second['width'], $second['height']])->toBe([96, 32])
        ->and($page->script('getComputedStyle(document.querySelector(".fi-page-content img.trama-picture")).borderTopWidth'))->toBe('0px')
        // The parenthesis is closed where the text ends, and the height written beside it holds.
        ->and([$open['width'], $open['height']])->toBe([96, 64])
        // Not a length: the width is as CSS draws it, the height holds, and nothing was added to the picture.
        ->and($quoted['height'])->toBe(64)
        ->and($page->script('document.body.dataset.broken === undefined && [...document.querySelectorAll(".fi-page-content img.trama-picture")].every((picture) => picture.getAttribute("onload") === null)'))->toBeTrue()
        ->and([$avatar['width'], $avatar['height'], $avatar['radius']])->toBe([96, 96, '9999px']);

    $page->assertNoJavaScriptErrors();
});

it('draws an avatar with a width as a square that wide, its initials and its picture with it, from each screen, and leaves one with no width at the size of its text', function (int $screen): void {
    $wide = $screen >= 1024;

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->avatar(null, 'Ada Lovelace')->width('8rem'),
        $display->avatar(GalleryPictures::LOGO, 'Acme Loom')->width('3rem')->width('8rem', from: Screen::Large),
        $display->avatar(null, 'Acme')->width('5rem')->shape(Shape::Rounded),
        // A share of what holds it: as tall as it is wide.
        $display->avatar(null, 'Acme')->width('25%'),
        // A width wins over the size.
        $display->avatar(null, 'Acme')->size(Size::ExtraLarge)->width('4rem'),
        // In a row that stretches its items, beside something taller: still a square.
        $display->row([$display->avatar(GalleryPictures::LOGO, 'Acme Loom')->width('4rem'), $display->image(GalleryPictures::LOGO, 'Acme')->height('10rem')])->verticalAlignment(VerticalAlignment::Stretch),
        $display->row([$display->avatar(null, 'Acme Loom')->width('4rem'), $display->image(GalleryPictures::LOGO, 'Acme')->height('10rem')])->verticalAlignment(VerticalAlignment::Center),
        // Beside a text longer than the row: the text breaks in lines, and the avatar keeps its width.
        $display->row([$display->avatar(null, 'Acme Loom')->width('4rem'), $display->text('The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again')]),
        $display->row([$display->avatar(null, 'Acme Loom'), $display->text('The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again')]),
        // With no width, as before.
        $display->avatar(null, 'Ada Lovelace'),
        $display->avatar(null, 'Ada Lovelace')->shape(Shape::Rounded),
    ], $screen);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-avatar").length === 11 && '.contentLoaded(), 'the eleven avatars');

    [$large, $byScreen, $rounded, $share, $sized, $stretched, $centered, $besideALongText, $plainBesideALongText, $plain, $plainRounded] = avatarsMeasured($page);
    $letters = (float) $page->script('parseFloat(getComputedStyle(document.querySelector(".fi-page-content .trama-display-piece")).fontSize)');

    // 8rem, and its initials 40% of it, as those of an avatar with no width are 0.6em in 1.5em.
    expect([$large['width'], $large['height'], $large['letters'], $large['radius']])->toBe([128, 128, 51.2, '9999px'])
        ->and([$byScreen['width'], $byScreen['height'], $byScreen['filled']])->toBe($wide ? [128, 128, true] : [48, 48, true])
        // Its rounded corners follow its width.
        ->and([$rounded['width'], $rounded['height'], $rounded['radius']])->toBe([80, 80, '20%'])
        ->and(abs($share['width'] - $share['room'] / 4))->toBeLessThan(0.5)
        ->and(abs($share['height'] - $share['width']))->toBeLessThan(0.5)
        ->and(abs($share['letters'] - $share['width'] * 0.4))->toBeLessThan(0.5)
        ->and([$sized['width'], $sized['height']])->toBe([64, 64])
        ->and([$stretched['width'], $stretched['height'], $stretched['filled']])->toBe([64, 64, true])
        ->and([$centered['width'], $centered['height']])->toBe([64, 64])
        // Beside a long text, an avatar keeps its width, and so does the box that holds it: nothing of it is over the text.
        ->and([$besideALongText['width'], $besideALongText['height'], $besideALongText['room']])->toBe([64, 64, 64])
        ->and(abs($plainBesideALongText['room'] - $plainBesideALongText['width']))->toBeLessThan(0.1)
        ->and(abs($plainBesideALongText['width'] - 1.5 * $letters))->toBeLessThan(0.1)
        // With no width: 1.5 times the letters of its text, its initials 0.6 of them, its rounded corners a fifth of it.
        ->and(abs($plain['width'] - 1.5 * $letters))->toBeLessThan(0.1)
        ->and(abs($plain['height'] - 1.5 * $letters))->toBeLessThan(0.1)
        ->and(abs($plain['letters'] - 0.6 * $letters))->toBeLessThan(0.1)
        ->and($plain['radius'])->toBe('9999px')
        ->and($plainRounded['radius'])->toBe('20%')
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['on a wide screen' => 1280, 'on a phone' => 390]);

it('holds a written measure where the room is narrower, as CSS does, and keeps an image with no measure within its room', function (): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->section([
            $display->avatar(null, 'Ada Lovelace')->width('8rem'),
            $display->text('Ada Lovelace')->span(2)->horizontalAlignment(HorizontalAlignment::Left),
        ])->columns(3)->horizontalAlignment(HorizontalAlignment::Center),
        $display->section([
            $display->image(GalleryPictures::LOGO, 'Acme')->width('12rem'),
            $display->text('Acme')->span(2),
        ])->columns(3),
        $display->section([
            $display->image(GalleryPictures::LOGO, 'Acme')->size(Size::ExtraLarge),
            $display->text('Acme')->span(2),
        ])->columns(3),
        // In a row, beside a text longer than the row: the avatar keeps the width it says.
        $display->row([$display->avatar(null, 'Acme Loom')->width('8rem'), $display->text('The shuttle jams on a long thread when the loom runs for hours, and the weaver stops it by hand, cuts the thread and ties it again')]),
    ], 390);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-avatar").length === 2 && document.querySelectorAll(".fi-page-content img.trama-picture").length === 2 && '.contentLoaded(), 'the avatars and the pictures');

    [$avatar, $inARow] = avatarsMeasured($page);
    [$written, $plain] = imagesMeasured($page);
    $cells = (array) $page->script('[...document.querySelectorAll(".fi-page-content .trama-grid")].map((grid) => grid.children[0].getBoundingClientRect().width)');

    // 8rem and 12rem, in a column narrower than that.
    expect($cells[0])->toBeLessThan(128)
        ->and([$avatar['width'], $avatar['height'], $avatar['letters']])->toBe([128, 128, 51.2])
        ->and($cells[1])->toBeLessThan(192)
        ->and([$written['width'], $written['height']])->toBe([192, 64])
        // No measure written: as wide as its column at most, as before.
        ->and(abs($plain['width'] - $cells[2]))->toBeLessThan(0.5)
        ->and([$inARow['width'], $inARow['height']])->toBe([128, 128]);

    $page->assertNoJavaScriptErrors();
});

/**
 * Every picture of the page that waits for its file or waited, an image or
 * an avatar, in the order of the document: its box, whether it waits, the
 * ground and the pulse of its skeleton, how it fits, and for an avatar
 * whether its initials are seen.
 *
 * @return list<array{width: float, height: float, waits: bool, ground: string, pulse: string, fit: string, initials: ?bool}>
 */
function picturesWaiting(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content img.trama-picture:not([alt="spacer"]), .fi-page-content .trama-avatar')].map((box) => {
            const picture = box.matches('img') ? box : box.querySelector('img')
            const style = getComputedStyle(box)
            const rect = box.getBoundingClientRect()
            const initials = box.querySelector('.trama-avatar-initials')
            const round = (number) => Math.round(number * 100) / 100
            const pulse = style.animationName
            // The ground as it is with the pulse at rest.
            box.style.animationName = 'none'
            const ground = getComputedStyle(box).backgroundColor
            box.style.animationName = ''

            return {
                width: round(rect.width),
                height: round(rect.height),
                waits: picture !== null && picture.classList.contains('trama-loading'),
                ground,
                pulse,
                fit: style.objectFit,
                initials: initials === null ? null : getComputedStyle(initials).visibility === 'visible',
            }
        })
    JS);
}

it('shows the skeleton of a picture while its file loads, in the box known before it arrives, and the picture in its place once it is there', function (): void {
    // A picture three times as wide as it is tall, at an address of the server: below the screen, the browser does not ask for it yet.
    Route::get('/pictures/loom.svg', fn () => response('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 40" width="120" height="40"><rect width="120" height="40" fill="#4f46e5"/></svg>', 200, ['Content-Type' => 'image/svg+xml']));
    $address = '/pictures/loom.svg';

    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        // What keeps the pictures under it out of sight, so they wait.
        $display->image(GalleryPictures::LOGO, 'spacer')->width('1rem')->height('9000px'),
        $display->image($address, 'Acme')->width('20rem')->height('12rem'),
        $display->image($address, 'Acme')->width('20rem')->aspectRatio('16 / 9'),
        $display->image($address, 'Acme')->size(Size::Medium)->aspectRatio('2 / 1'),
        $display->image($address, 'Acme')->width('10rem')->height('5rem')->aspectRatio('1'),
        $display->image($address, 'Acme')->width('10rem'),
        $display->image($address, 'Acme')->size(Size::Medium),
        $display->image($address, 'Acme')->height('5rem'),
        $display->image($address, 'Acme')->shape(Shape::Circle)->width('4rem')->height('4rem'),
        $display->avatar($address, 'Ada Lovelace')->width('8rem'),
        $display->avatar($address, 'Ada Lovelace')->shape(Shape::Rounded),
    ]);
    until($page, 'document.querySelector(".trama-skeleton") === null && document.querySelectorAll(".fi-page-content .trama-avatar").length === 2 && document.fonts.status === "loaded" && document.querySelector("img[alt=spacer]").complete && ! document.querySelector("img[alt=spacer]").classList.contains("trama-loading")', 'the display and its spacer, which the browser had before it was asked for');

    $ground = $page->script('(() => { const block = document.createElement("div"); block.className = "trama-skeleton"; block.innerHTML = "<span class=\\"trama-skeleton-bar\\"></span>"; document.body.append(block); const ground = getComputedStyle(block.firstChild).backgroundColor; block.remove(); return ground })()');
    $letters = (float) $page->script('parseFloat(getComputedStyle(document.querySelector(".fi-page-content .trama-display-piece")).fontSize)');
    $waiting = picturesWaiting($page);
    [$both, $proportioned, $sizedAndProportioned, $all, $wide, $sized, $tall, $round, $avatar, $small] = $waiting;

    // Each one waits, on the ground of the skeleton of a block, which pulses.
    expect(array_unique(array_column($waiting, 'waits')))->toBe([true])
        ->and(array_unique(array_column($waiting, 'ground')))->toBe([$ground])
        ->and(array_unique(array_column($waiting, 'pulse')))->toBe(['trama-skeleton-ground'])
        // Both measures, or one and a proportion: the box is known.
        ->and([$both['width'], $both['height']])->toBe([320, 192])
        ->and([$proportioned['width'], $proportioned['height']])->toBe([320, 180])
        ->and([$sizedAndProportioned['width'], $sizedAndProportioned['height']])->toBe([128, 64])
        // Both measures win over a proportion.
        ->and([$all['width'], $all['height']])->toBe([160, 80])
        // One measure or a size alone: the written side, and the height of the scale for the other.
        ->and([$wide['width'], $wide['height']])->toBe([160, 32])
        ->and([$sized['width'], $sized['height']])->toBe([64, 64])
        ->and([$tall['width'], $tall['height']])->toBe([32, 80])
        // In its shape.
        ->and($page->script('getComputedStyle([...document.querySelectorAll(".fi-page-content img.trama-picture")].at(-1)).borderTopLeftRadius'))->toBe('9999px')
        // An avatar is a square, with a width or none, and shows no initials while it waits.
        ->and([$avatar['width'], $avatar['height'], $avatar['initials']])->toBe([128, 128, false])
        ->and(abs($small['width'] - 1.5 * $letters))->toBeLessThan(0.1)
        ->and(abs($small['height'] - 1.5 * $letters))->toBeLessThan(0.1)
        ->and($small['initials'])->toBeFalse();

    // They come into sight: the browser asks for each file, and each picture takes the place of its skeleton.
    $page->script('window.scrollTo(0, document.documentElement.scrollHeight)');
    until($page, '[...document.querySelectorAll(".fi-page-content img")].every((picture) => picture.complete && picture.naturalWidth > 0 && ! picture.classList.contains("trama-loading"))', 'every picture arrived');

    $arrived = picturesWaiting($page);
    [$both, $proportioned, $sizedAndProportioned, $all, $wide, $sized, $tall, $round, $avatar, $small] = $arrived;

    expect(array_unique(array_column($arrived, 'pulse')))->toBe(['none'])
        ->and(array_unique(array_column(array_slice($arrived, 0, 8), 'ground')))->toBe(['rgba(0, 0, 0, 0)'])
        // Nothing moved where the box was known, and the picture fills it, cut.
        ->and([$both['width'], $both['height'], $both['fit']])->toBe([320, 192, 'cover'])
        ->and([$proportioned['width'], $proportioned['height'], $proportioned['fit']])->toBe([320, 180, 'cover'])
        ->and([$sizedAndProportioned['width'], $sizedAndProportioned['height'], $sizedAndProportioned['fit']])->toBe([128, 64, 'cover'])
        ->and([$all['width'], $all['height']])->toBe([160, 80])
        // The side that was not known is the one of the proportion of the picture.
        ->and([$wide['width'], $wide['height']])->toBe([160, 53.33])
        ->and([$sized['width'], $sized['height']])->toBe([192, 64])
        ->and([$tall['width'], $tall['height']])->toBe([240, 80])
        ->and([$avatar['width'], $avatar['height']])->toBe([128, 128]);

    // The server draws the display again, waiting once more: a picture that is there does not go back to its skeleton.
    $page->script('window.__drawnAgain = false; Promise.all(window.Livewire.all().map((component) => component.$wire.$refresh())).then(() => { window.__drawnAgain = true })');
    until($page, 'window.__drawnAgain === true', 'the blocks drawn again');

    expect($page->script('[...document.querySelectorAll(".fi-page-content img")].some((picture) => picture.classList.contains("trama-loading"))'))->toBeFalse();

    $page->assertNoJavaScriptErrors();
});

it('ends the skeleton of a picture that does not load as before, the alternative of an image and the initials of an avatar, and draws none with no address', function (): void {
    $page = aDisplayOfGrids(static fn (DisplayFactory $display): array => [
        $display->image('/pictures/no-such-picture.png', 'The logo of Acme')->width('10rem')->height('5rem'),
        $display->avatar('/pictures/no-such-picture.png', 'Grace Hopper')->width('4rem'),
        $display->image(null, 'Nothing'),
        $display->avatar(null, 'Ada Lovelace')->width('4rem'),
    ]);
    until($page, 'document.querySelector(".trama-skeleton") === null && document.querySelectorAll(".fi-page-content .trama-avatar").length === 2 && document.querySelector(".fi-page-content .trama-avatar img") === null && document.querySelector(".fi-page-content img.trama-loading") === null', 'the two pictures failed');

    [$image, $failed, $none] = picturesWaiting($page);

    // The image is there with its alternative, in the box it said; each avatar shows its initials, on its own ground.
    expect($page->script('document.querySelectorAll(".fi-page-content img.trama-picture").length'))->toBe(1)
        ->and($page->script('document.querySelector(".fi-page-content img.trama-picture").alt'))->toBe('The logo of Acme')
        ->and([$image['width'], $image['height'], $image['waits'], $image['pulse'], $image['ground']])->toBe([160, 80, false, 'none', 'rgba(0, 0, 0, 0)'])
        ->and([$failed['width'], $failed['waits'], $failed['pulse'], $failed['initials']])->toBe([64, false, 'none', true])
        ->and([$none['width'], $none['waits'], $none['pulse'], $none['initials']])->toBe([64, false, 'none', true])
        ->and($failed['ground'])->toBe($none['ground']);
});

it('places an avatar, with a width or none, and an image with a width where its grid or its section says, in its cell: the avatar keeps no space of its own at its side', function (string $place): void {
    $columns = static fn ($factory, HorizontalAlignment $alignment): array => [
        columnsIn($factory, [$factory->avatar(null, 'Ada Lovelace')->width('3.5rem'), $factory->text('Ada')->span(2)])->columns(3)->horizontalAlignment($alignment),
        columnsIn($factory, [$factory->avatar(null, 'Ada Lovelace'), $factory->text('Ada')->span(2)])->columns(3)->horizontalAlignment($alignment),
        columnsIn($factory, [$factory->image(GalleryPictures::LOGO, 'Acme')->width('3.5rem'), $factory->text('Ada')->span(2)])->columns(3)->horizontalAlignment($alignment),
    ];

    $page = onAPageOrInADisplay($place, static fn ($factory): array => [...$columns($factory, HorizontalAlignment::Center), ...$columns($factory, HorizontalAlignment::Right)], 390);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-grid").length === 6 && '.contentLoaded(), 'the six grids');

    // For each grid, the room its first column leaves at the left and at the right of its picture.
    $rooms = (array) $page->script(<<<'JS'
        [...document.querySelectorAll('.fi-page-content .trama-grid')].map((grid) => {
            const style = getComputedStyle(grid)
            const left = grid.getBoundingClientRect().left + parseFloat(style.paddingLeft)
            const right = left + parseFloat(style.gridTemplateColumns)
            const picture = grid.children[0].querySelector('.trama-avatar, img.trama-picture').getBoundingClientRect()

            return [Math.round((picture.left - left) * 100) / 100, Math.round((right - picture.right) * 100) / 100]
        })
    JS);

    foreach (array_slice($rooms, 0, 3) as [$atTheLeft, $atTheRight]) {
        expect(abs((float) $atTheLeft - (float) $atTheRight))->toBeLessThan(0.5);
    }

    foreach (array_slice($rooms, 3) as [$atTheLeft, $atTheRight]) {
        expect(abs((float) $atTheRight))->toBeLessThan(0.5)->and((float) $atTheLeft)->toBeGreaterThan(10);
    }

    $page->assertNoJavaScriptErrors();
})->with(['in a section of a display' => 'a display', 'in a grid of a page' => 'a page']);
