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

it('places the items of a grid and of the body of a section by their horizontal alignment with one rule, on every screen and from each screen, beside the alignment of their text', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');
    $places = ['left' => 'normal', 'center' => 'center', 'right' => 'end'];
    $texts = ['left' => 'start', 'center' => 'center', 'right' => 'end'];

    foreach (['', ...array_map(static fn (Screen $screen): string => $screen->key().'-', Screen::cases())] as $screen) {
        foreach ($places as $alignment => $place) {
            expect($built)
                ->toMatch('#(?<![\w.-])\.trama-grid\.trama-'.$screen.'align-'.$alignment.'\s*\{\s*justify-items:\s*'.$place.';?\s*\}#')
                ->toMatch('#(?<![\w.-])\.trama-'.$screen.'align-'.$alignment.'\s*\{\s*text-align:\s*'.$texts[$alignment].';?\s*\}#');
        }
    }
});

it('places at its side an item that says its own alignment, in a stack, a grid and a section, on every screen and from each screen, and never in a row', function (): void {
    $built = (string) file_get_contents(dirname(__DIR__, 2).'/dist/panel.css');
    $sides = ['left' => ['flex-start', 'start'], 'center' => ['center', 'center'], 'right' => ['flex-end', 'end']];

    foreach (['', ...array_map(static fn (Screen $screen): string => $screen->key().'-', Screen::cases())] as $screen) {
        foreach ($sides as $alignment => [$inAStack, $inACell]) {
            $said = '\.trama-text-aligned\.trama-'.$screen.'align-'.$alignment;

            expect($built)
                // In a stack, across it: the piece itself, or the box that holds it. A row takes it back.
                ->toMatch('#\.trama-container\s*>\s*'.$said.',[^{]*:has\('.$said.'\)\s*\{\s*align-self:\s*var\(--trama-own,\s*'.$inAStack.'\);?\s*\}#')
                // In a grid and in a section, whose body is a grid, in its cell: one rule for both.
                ->toMatch('#(?<![\w.>-])\.trama-grid-item:has\([^{]*'.$said.'\)\s*\{\s*justify-self:\s*'.$inACell.';?\s*\}#')
                ->not->toMatch('#\.trama-section-content\s*>\s*'.$said.'#');
        }

        // A row, on every screen and from the screen it is a row from, places its items itself.
        expect($built)->toMatch('#\.trama-'.$screen.'row\s*\{\s*--trama-own:\s*auto;#');
    }

    // Every row and stack starts again: a stack inside a row places its own items.
    expect($built)->toMatch('#\.trama-container\s*\{[^}]*--trama-own:\s*initial;#');
});
