<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;

/*
 * An option of how something looks takes from: Screen: it holds from that
 * screen up, written several times the widest that applies wins, and with no
 * screen it holds on every screen. Each is drawn as one class for every
 * screen, "trama-{screen}-...", which the stylesheet applies from that screen.
 */

it('draws the size of a text on every screen and from each screen written, in the order of the screens', function (): void {
    $cell = new CellFactory;

    expect($cell->text('Ana')->size(Size::ExtraLarge, from: Screen::Large)->size(Size::Large)->size(Size::Medium, from: Screen::Small)->draw())
        ->toBe('<span class="trama-display-size-large trama-small-display-size-medium trama-large-display-size-extra-large">Ana</span>')
        // With no screen written, as before.
        ->and($cell->text('Ana')->size(Size::Large)->draw())->toBe('<span class="trama-display-size-large">Ana</span>')
        ->and($cell->text('Ana')->draw())->toBe('Ana');
});

it('draws the size of a text and the alignment of its stack by screen, the left of a screen undoing a narrower one', function (): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->render([
        $display->stack([$display->text('12')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Medium)->label('Open')])
            ->horizontalAlignment(HorizontalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
    ])->render();

    expect($html)->toContain('<div class="trama-container trama-stack trama-align-center trama-large-align-left">')
        ->toContain('<dd class="trama-display-text trama-display-size-large trama-medium-display-size-extra-large">12</dd>');
});

it('draws the size of code, an avatar and a picture, and the space of a separator, by screen', function (): void {
    $cell = new CellFactory;

    expect($cell->code('Command', 'make check')->size(Size::Small)->size(Size::Large, from: Screen::ExtraLarge)->draw())->toStartWith('<span class="trama-piece-code trama-display-size-small trama-extra-large-display-size-large">')
        ->and($cell->avatar(null, 'Ada Lovelace')->size(Size::Large, from: Screen::Medium)->draw())->toStartWith('<span class="trama-medium-display-size-large"><span class="trama-avatar')
        ->and($cell->image('https://example.com/a.png', 'A')->size(Size::Large, from: Screen::Large)->draw())->toContain('class="trama-picture trama-loading trama-picture-small trama-large-picture-large"')
        ->and($cell->separator()->spacing(Size::Large, from: Screen::Large)->draw())->toBe('<hr class="trama-piece-separator trama-large-separator-space-large">')
        // No space from a screen undoes the space of every screen.
        ->and($cell->separator()->spacing(Size::Medium)->draw())->toBe('<hr class="trama-piece-separator trama-separator-space-medium">');
});
