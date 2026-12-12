<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Screen;
use Trama\Screen\Weight;

/*
 * Keys and values have the colour and the weight of a text, as any piece that
 * holds text, by screen; a map that is missing keeps the muted dash.
 */

it('draws a map in its colour and its weight, on every screen and from a screen', function (): void {
    $display = new DisplayFactory;

    expect($display->keyValues(['plan' => 'team'])->color(Color::Muted)->weight(Weight::Bold, from: Screen::Medium)->draw())
        ->toStartWith('<div class="trama-display-color-muted trama-medium-display-weight-bold"><dl class="trama-key-values">')
        ->and($display->keyValues(null)->color(Color::Danger)->draw())->toBe('<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>');
});
