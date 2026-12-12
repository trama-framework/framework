<?php

declare(strict_types=1);

use Trama\Screen\Screen;

/*
 * The screens are written once in the stylesheet: the list the build copies
 * each family of options into. It is the list of Screen, in its order.
 */

it('lists in the stylesheet the screens of Screen, in their order, from the narrowest', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/panel.css');

    preg_match('#/\* @screens ([^*]+) \*/#', $css, $found);
    $keys = array_map(static fn (string $entry): string => strtok(trim($entry), ' '), explode(',', $found[1] ?? ''));

    expect($keys)->toBe(array_map(static fn (Screen $screen): string => $screen->key(), Screen::cases()));
});

it('builds a rule of each family for each screen, its class renamed for the screen', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');

    foreach (Screen::cases() as $screen) {
        expect($built)->toContain(".trama-{$screen->key()}-display-size-large", ".trama-grid-{$screen->key()}", "--trama-line-clamp-{$screen->key()}");
    }
});
