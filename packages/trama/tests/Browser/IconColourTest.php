<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * An icon in the place of the text of a cell takes the colour of that text,
 * in light and in dark: a cell greys the icons of its own.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);

    Route::group([], PlainPanel::routes());
});

it('draws the icon of a cell in the colour of its text, in light and in dark', function (string $scheme): void {
    $page = visit('/admin/_trama/gallery/icon', ['colorScheme' => $scheme]);

    $colours = $page->script('[...document.querySelectorAll(".fi-ta-text .trama-value-icon")].map((icon) => [getComputedStyle(icon.parentElement).color, getComputedStyle(icon).color])');

    expect($colours)->toHaveCount(2);

    foreach ($colours as [$text, $icon]) {
        expect($icon)->toBe($text);
    }

    // The two rows are of two colours: success and danger, not one grey.
    expect($colours[0][0])->not->toBe($colours[1][0]);

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);
