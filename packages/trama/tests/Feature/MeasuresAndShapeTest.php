<?php

declare(strict_types=1);

use Trama\Screen\Piece\AvatarPiece;
use Trama\Screen\Piece\ImagePiece;
use Trama\Screen\Screen;
use Trama\Screen\Service\Measure;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;

/*
 * An image and an avatar say their measures as CSS writes a length: the
 * text is passed on as it is, in a custom property of the element, one for
 * every screen and one for each screen written, and it sets that measure
 * and nothing else. Their shape is one service, chained, by screen.
 */

/** The classes and the style of the first picture drawn. */
function pictureDrawn(string $html): array
{
    preg_match('#<img class="([^"]*)"(?: style="([^"]*)")? src=#', $html, $found);

    return [$found[1] ?? null, html_entity_decode($found[2] ?? '')];
}

it('draws an image with one measure as that measure alone, so the picture keeps its proportion: no height of the place beside a width', function (): void {
    $cell = new CellFactory;

    expect($cell->image('https://example.com/a.png', 'A')->width('100%')->draw())
        ->toBe('<img class="trama-picture trama-loading trama-picture-small trama-picture-auto trama-width" style="--trama-width: 100%" src="https://example.com/a.png" alt="A" loading="lazy">')
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->height('8rem')->draw()))->toBe(['trama-picture trama-loading trama-picture-small trama-height', '--trama-height: 8rem'])
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->width('calc(100% - 2rem)')->draw()))->toBe(['trama-picture trama-loading trama-picture-small trama-picture-auto trama-width', '--trama-width: calc(100% - 2rem)'])
        // With no measure: the height of its place.
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->draw()))->toBe(['trama-picture trama-loading trama-picture-small', '']);
});

it('draws an image with both measures and its shape, and each measure from each screen written', function (): void {
    $cell = new CellFactory;

    expect(pictureDrawn($cell->image('https://example.com/a.png', 'A')->width('8rem')->height('8rem')->shape(Shape::Circle)->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-height trama-width trama-shape-circle', '--trama-width: 8rem; --trama-height: 8rem'])
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->width('20rem', from: Screen::Large)->width('100%')->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-picture-auto trama-width trama-large-width', '--trama-width: 100%; --trama-width-large: 20rem'])
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->height('4rem')->height('8rem', from: Screen::Medium)->shape(Shape::Square)->shape(Shape::Rounded, from: Screen::Medium)->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-height trama-medium-height trama-shape-square trama-medium-shape-rounded', '--trama-height: 4rem; --trama-height-medium: 8rem'])
        // With no shape said, none is drawn: the corners of an image.
        ->and(pictureDrawn($cell->image('https://example.com/a.png', 'A')->size(Size::Large)->draw()))->toBe(['trama-picture trama-loading trama-picture-large', '']);
});

it('lets a measure win over the size for its side, and refuses nothing', function (): void {
    $cell = new CellFactory;
    $image = $cell->image('https://example.com/a.png', 'A');

    // The height of Large and the whole width.
    expect(pictureDrawn($image->size(Size::Large)->width('100%')->draw()))->toBe(['trama-picture trama-loading trama-picture-large trama-width', '--trama-width: 100%'])
        // A height written wins over the size, in either order.
        ->and(pictureDrawn($image->size(Size::Large)->height('3rem')->draw()))->toBe(['trama-picture trama-loading trama-picture-large trama-height', '--trama-height: 3rem'])
        ->and(pictureDrawn($image->height('3rem')->size(Size::Large)->draw()))->toBe(['trama-picture trama-loading trama-picture-large trama-height', '--trama-height: 3rem'])
        // From its screen up: under it the size holds, and a size of a wider screen does not take the height back.
        ->and(pictureDrawn($image->size(Size::Large)->height('3rem', from: Screen::Medium)->size(Size::ExtraLarge, from: Screen::Large)->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-large trama-medium-height', '--trama-height-medium: 3rem']);
});

it('gives an image with a width from a screen, and no height said, the height of its place under that screen and the one of its proportion from it', function (): void {
    $cell = new CellFactory;
    $image = $cell->image('https://example.com/a.png', 'A');

    expect(pictureDrawn($image->width('20rem', from: Screen::Large)->draw()))->toBe(['trama-picture trama-loading trama-picture-small trama-large-picture-auto trama-large-width', '--trama-width-large: 20rem'])
        // Once only: a wider width changes nothing of the height.
        ->and(pictureDrawn($image->width('10rem', from: Screen::Medium)->width('20rem', from: Screen::Large)->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-medium-picture-auto trama-medium-width trama-large-width', '--trama-width-medium: 10rem; --trama-width-large: 20rem'])
        // A size said holds, whatever the screen of the width.
        ->and(pictureDrawn($image->size(Size::Medium)->width('20rem', from: Screen::Large)->draw()))->toBe(['trama-picture trama-loading trama-picture-medium trama-large-width', '--trama-width-large: 20rem'])
        // On a page, the height of its place is the large one.
        ->and(pictureDrawn($image->width('20rem', from: Screen::Large)->drawAt(Size::Large)))->toBe(['trama-picture trama-loading trama-picture-large trama-large-picture-auto trama-large-width', '--trama-width-large: 20rem']);
});

it('ends a measure where its value ends: what is written after it is not passed on', function (string $written, string $passedOn): void {
    expect(Measure::alone($written))->toBe($passedOn);
})->with([
    'a length' => ['8rem', '8rem'],
    'a calculation' => ['calc(100% - 2rem)', 'calc(100% - 2rem)'],
    'a custom property with what stands in for it' => ['var(--side, 8rem)', 'var(--side, 8rem)'],
    'not a measure at all: for CSS to say' => ['wide', 'wide'],
    'spaces around it' => ['  8rem ', '8rem'],
    'a second declaration' => ['8rem; color: red', '8rem'],
    'a second declaration after a line break' => ["8rem\n;color: red", '8rem'],
    'a semicolon inside a parenthesis is of the value' => ['calc(1rem; 2rem)', 'calc(1rem; 2rem)'],
    'a semicolon inside quotes is of the value' => ['"a;b"; color: red', '"a;b"'],
    'a parenthesis left open is closed' => ['calc(100% - 2rem', 'calc(100% - 2rem)'],
    'every box left open is closed, the innermost first' => ['calc((1rem + [2', 'calc((1rem + [2]))'],
    'quotes left open are closed' => ['"8rem; color: red', '"8rem; color: red"'],
    'a comment left open is closed' => ['8rem /* wide; color: red', '8rem /* wide; color: red*/'],
    'a semicolon after a comment ends it' => ['8rem /* ; */; color: red', '8rem /* ; */'],
    'a backslash at the end takes nothing' => ['8rem\\', '8rem'],
    'a backslash takes the semicolon after it' => ['8rem\; color: red', '8rem\; color: red'],
    'an address with no quotes ends at its parenthesis, quotes and all' => ['url(a"b); color: red', 'url(a"b)'],
    'an address with no quotes left open is closed' => ['url(a;b', 'url(a;b)'],
    'an address in quotes is a text in quotes' => ['url("a)b"); color: red', 'url("a)b")'],
    'a closing brace closes nothing' => ['8rem}; color: red', '8rem}'],
    'nothing' => ['', ''],
]);

it('passes a measure on escaped, so it never closes its style, and keeps a faulty width away from the height written beside it', function (): void {
    $cell = new CellFactory;
    $image = $cell->image('https://example.com/a.png', 'A');

    expect($image->width('8rem" onload="alert(1)')->draw())
        ->toBe('<img class="trama-picture trama-loading trama-picture-small trama-picture-auto trama-width" style="--trama-width: 8rem&quot; onload=&quot;alert(1)" src="https://example.com/a.png" alt="A" loading="lazy">')
        ->and($image->width('8rem</style><script>alert(1)</script>')->draw())->toContain('style="--trama-width: 8rem&lt;/style&gt;&lt;script&gt;alert(1)&lt;/script&gt;" src=')
        ->and(pictureDrawn($image->width('8rem; height: 1px')->draw()))->toBe(['trama-picture trama-loading trama-picture-small trama-picture-auto trama-width', '--trama-width: 8rem'])
        // The parenthesis left open would take the height with it: closed, each is read alone.
        ->and(pictureDrawn($image->width('calc(100%')->height('4rem')->draw()))->toBe(['trama-picture trama-loading trama-picture-small trama-height trama-width', '--trama-width: calc(100%); --trama-height: 4rem'])
        ->and($cell->avatar(null, 'Ada Lovelace')->width('8rem; height: 1px')->draw())->toContain('style="--trama-width: 8rem" aria-hidden');
});

it('draws an avatar with a width as that width, by screen, its initials inside, and gives it no height of its own', function (): void {
    $cell = new CellFactory;

    expect($cell->avatar(null, 'Ada Lovelace')->width('8rem')->draw())
        ->toBe('<span class="trama-avatar trama-shape-circle trama-width" style="--trama-width: 8rem" aria-hidden="true"><span class="trama-avatar-initials">AL</span></span>')
        ->and($cell->avatar('https://example.com/a.png', 'Ada Lovelace')->width('3rem')->width('8rem', from: Screen::Large)->draw())
        ->toStartWith('<span class="trama-avatar trama-shape-circle trama-width trama-large-width" style="--trama-width: 3rem; --trama-width-large: 8rem" aria-hidden="true"><span class="trama-avatar-initials">AL</span><img class="trama-loading" src="https://example.com/a.png"')
        // With no width, as before: it follows the text beside it, and size() is a step of that scale.
        ->and($cell->avatar(null, 'Ada Lovelace')->draw())->toBe('<span class="trama-avatar trama-shape-circle" aria-hidden="true"><span class="trama-avatar-initials">AL</span></span>')
        ->and($cell->avatar(null, 'Ada Lovelace')->size(Size::Large)->draw())->toStartWith('<span class="trama-display-size-large"><span class="trama-avatar trama-shape-circle" aria-hidden="true">')
        ->and(method_exists(AvatarPiece::class, 'height'))->toBeFalse()
        ->and(method_exists(ImagePiece::class, 'height'))->toBeTrue();
});

it('chains the shape of an avatar, by screen, a circle with none said, and takes no shape as an argument', function (): void {
    $cell = new CellFactory;

    expect($cell->avatar(null, 'Acme')->shape(Shape::Rounded)->draw())->toStartWith('<span class="trama-avatar trama-shape-rounded" aria-hidden="true">')
        ->and($cell->avatar(null, 'Acme')->shape(Shape::Square)->shape(Shape::Circle, from: Screen::Medium)->draw())->toStartWith('<span class="trama-avatar trama-shape-square trama-medium-shape-circle" aria-hidden="true">')
        ->and($cell->avatar(null, 'Acme')->draw())->toStartWith('<span class="trama-avatar trama-shape-circle" aria-hidden="true">')
        // No shape and no picture: nothing. No shape on some screens only: the initials are there for the others, and the stylesheet hides them where the shape is none.
        ->and($cell->avatar(null, 'Acme')->shape(Shape::None)->draw())->toBe('')
        ->and($cell->avatar(null, 'Acme')->shape(Shape::None)->shape(Shape::Circle, from: Screen::Medium)->draw())
        ->toBe('<span class="trama-avatar trama-shape-none trama-medium-shape-circle" aria-hidden="true"><span class="trama-avatar-initials">A</span></span>')
        ->and(new ReflectionMethod(CellFactory::class, 'avatar')->getNumberOfParameters())->toBe(2);
});

it('builds one rule of each measure and of each shape for every screen, each reading the custom property of its screen', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    foreach (['', ...array_map(static fn (Screen $screen): string => $screen->key(), Screen::cases())] as $screen) {
        $class = $screen === '' ? '' : $screen.'-';
        $property = $screen === '' ? '' : '-'.$screen;

        expect($built)
            ->toMatch('#(?<![\w.-])\.trama-'.$class.'width\s*\{[^}]*(?<![\w-])width:\s*var\(--trama-width'.$property.'\)#')
            ->toMatch('#\.trama-picture\.trama-'.$class.'height\s*\{[^}]*(?<![\w-])height:\s*var\(--trama-height'.$property.'\)#')
            ->toMatch('#\.trama-picture\.trama-'.$class.'ratio\s*\{[^}]*aspect-ratio:\s*var\(--trama-ratio'.$property.'\)#')
            // An avatar with a width is a square, and its initials follow its width.
            ->toMatch('#\.trama-avatar\.trama-'.$class.'width\s*\{[^}]*aspect-ratio:\s*1#')
            ->toMatch('#\.trama-avatar\.trama-'.$class.'width\s*>\s*\.trama-avatar-initials\s*\{\s*font-size:\s*40cqw;?\s*\}#')
            ->toMatch('#(?<![\w.-])\.trama-'.$class.'shape-circle\s*\{\s*border-radius:#');
    }

    // From a screen, a width alone undoes the height of the place.
    expect($built)->toMatch('#\.trama-picture\.trama-large-picture-auto\s*\{[^}]*height:\s*auto#');
});

it('gives an image a proportion as CSS writes it, by screen, contained as a measure is, and none to an avatar', function (): void {
    $cell = new CellFactory;
    $image = $cell->image('https://example.com/a.png', 'A');

    expect(pictureDrawn($image->width('100%')->aspectRatio('16 / 9')->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-picture-auto trama-width trama-ratio', '--trama-width: 100%; --trama-ratio: 16 / 9'])
        ->and(pictureDrawn($image->aspectRatio('1')->aspectRatio('4 / 3', from: Screen::Large)->draw()))
        ->toBe(['trama-picture trama-loading trama-picture-small trama-ratio trama-large-ratio', '--trama-ratio: 1; --trama-ratio-large: 4 / 3'])
        // What comes after the value is not passed on.
        ->and(pictureDrawn($image->aspectRatio('16 / 9; height: 1px')->draw())[1])->toBe('--trama-ratio: 16 / 9')
        ->and(method_exists(AvatarPiece::class, 'aspectRatio'))->toBeFalse()
        ->and(method_exists(ImagePiece::class, 'aspectRatio'))->toBeTrue();
});

it('draws a picture waiting for its file, an image and an avatar, and no picture at all with no address', function (): void {
    $cell = new CellFactory;

    expect($cell->image('https://example.com/a.png', 'A')->draw())->toBe('<img class="trama-picture trama-loading trama-picture-small" src="https://example.com/a.png" alt="A" loading="lazy">')
        ->and($cell->avatar('https://example.com/a.png', 'Ada Lovelace')->draw())->toContain('<span class="trama-avatar-initials">AL</span><img class="trama-loading" src="https://example.com/a.png" alt=""')
        // No address: nothing waits.
        ->and($cell->image(null, 'A')->draw())->toBe('')
        ->and($cell->avatar(null, 'Ada Lovelace')->draw())->not->toContain('trama-loading');
});

it('gives the skeleton of a picture the ground of a block, a pulse of the ground alone that stops with reduced motion, and the side nothing written gives', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    expect($built)
        ->toMatch('#\.trama-picture\.trama-loading\s*\{[^}]*min-width:[^;]*--trama-wait-width[^;]*--trama-scale[^;]*;[^}]*min-height:[^;]*--trama-wait-height[^}]*background-color:\s*var\(--trama-skeleton-bg\)[^}]*animation:[^;}]*trama-skeleton-ground#')
        ->toMatch('#\.trama-avatar:has\(\s*>\s*\.trama-loading\)\s*>\s*\.trama-avatar-initials\s*\{\s*visibility:\s*hidden#')
        ->toMatch('#prefers-reduced-motion:\s*reduce\)\s*\{[^{}]*\.trama-picture\.trama-loading[^{}]*\{\s*animation:\s*none#')
        // A written width is no longer limited to its room.
        ->toMatch('#(?<![\w.-])\.trama-width\s*\{[^}]*max-width:\s*none#')
        ->not->toMatch('#\.trama-avatar\.trama-width\s*\{[^}]*max-width#');
});
