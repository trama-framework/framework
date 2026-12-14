<?php

declare(strict_types=1);

use Trama\Screen\Screen;

/*
 * The limit of the width of an item of a stack, as the stylesheet is built:
 * given by every row and stack, taken back by a row on every screen and
 * from each screen, and both with a selector that weighs nothing, so that a
 * width a piece says for itself wins. What it does to a page is measured in
 * a browser.
 */

it('limits the items of a stack to its room and takes the limit back in a row, on every screen and from each screen, with a selector that weighs nothing', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    // Every item but the values of a display, a grid that counts its columns in the room it is given.
    expect($built)->toMatch('#:where\(\.trama-container\)\s*>\s*:where\(:not\(\.trama-display-values\)\)\s*\{\s*max-width:\s*100%;?\s*\}#');

    foreach (['', ...array_map(static fn (Screen $screen): string => $screen->key().'-', Screen::cases())] as $screen) {
        expect($built)->toMatch('#:where\(\.trama-'.$screen.'row\)\s*>\s*\*\s*\{\s*max-width:\s*revert-layer;?\s*\}#');
    }

    // The limit comes before every rule that takes it back: of two selectors that weigh the same, the last one wins.
    preg_match_all('#:where\(\.trama-(?:container|[\w-]*row)\)\s*>\s*[^{]+\{\s*max-width:\s*([\w%-]+)#', $built, $found);

    expect($found[1])->toBe(['100%', ...array_fill(0, count(Screen::cases()) + 1, 'revert-layer')]);
});

it('limits the items of a section to its body with a selector that weighs nothing, the values of a display left out', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    expect($built)->toMatch('#:where\(\.trama-section-content\)\s*>\s*:where\(:not\(\.trama-display-values\)\)\s*\{\s*max-width:\s*100%;?\s*\}#');
});
