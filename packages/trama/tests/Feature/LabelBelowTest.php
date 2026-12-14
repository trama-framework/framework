<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;

/*
 * A piece with its label below it: the number first, as it is read, and the
 * label placed under it; still first for a screen reader.
 */

it('places the label under the piece, keeping it first for a screen reader, the piece with its size and its colour', function (): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->render([
        $display->text('2')->size(Size::ExtraLarge)->color(Color::Warning)->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
        $display->text('5')->label('Followers'),
    ])->render();

    expect($html)->toMatch('#<dl class="trama-display-value trama-label-below">\s*<dt class="trama-display-label">Reviews asked of me</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-color-warning">2</dd>#')
        // A piece without it keeps its label above.
        ->and($html)->toMatch('#<dl class="trama-display-value">\s*<dt class="trama-display-label">Followers</dt>#');
});

it('keeps the short dash of a missing text and the grey bar of a skeleton, the label under them', function (): void {
    $display = new DisplayFactory;
    $grid = $display->section([$display->text(null)->size(Size::ExtraLarge)->label('Open pull requests', fn (LabelStyle $label) => $label->below())])->columns(1, from: Screen::Medium);

    expect(app(DisplayRenderer::class)->render([$grid])->render())->toMatch('#trama-label-below">\s*<dt class="trama-display-label">Open pull requests</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-color-muted"><span aria-hidden="true">#')
        ->and(app(DisplayRenderer::class)->skeleton([$grid], 'Loading')->render())->toMatch('#trama-label-below">\s*<dt class="trama-display-label">Open pull requests</dt>\s*<dd[^>]*><span class="trama-skeleton-bar"#');
});
