<?php

declare(strict_types=1);

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Size;

/*
 * A value of a display with its label under it: the number first, as it is
 * read, and the label placed under it; still first for a screen reader.
 */

it('places the label under the value, keeping it first for a screen reader, with the size, the colour and the alignment of the value', function (): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->render([
        $display->value('Reviews asked of me', '2')->size(Size::ExtraLarge)->color(Color::Warning)->horizontalAlignment(HorizontalAlignment::Center)->labelBelow(),
        $display->value('Followers', '5'),
    ])->render();

    expect($html)->toMatch('#<div class="trama-display-value trama-align-center trama-label-below">\s*<dt class="trama-display-label">Reviews asked of me</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-weight-normal trama-display-color-warning">2</dd>#')
        // A value without it keeps its label above.
        ->and($html)->toMatch('#<div class="trama-display-value">\s*<dt class="trama-display-label">Followers</dt>#');
});

it('keeps the short dash of a missing value and the grey bar of a skeleton, the label under them', function (): void {
    $display = new DisplayFactory;
    $columns = $display->grid([$display->value('Open pull requests', null)->size(Size::ExtraLarge)->labelBelow()]);

    expect(app(DisplayRenderer::class)->render([$columns])->render())->toMatch('#trama-label-below">\s*<dt class="trama-display-label">Open pull requests</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-weight-normal trama-display-color-muted"><span aria-hidden="true">#')
        ->and(app(DisplayRenderer::class)->skeleton([$columns], 'Loading')->render())->toMatch('#trama-label-below">\s*<dt class="trama-display-label">Open pull requests</dt>\s*<dd[^>]*><span class="trama-skeleton-bar"#');
});
