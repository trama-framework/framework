<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Screen\Gallery\GalleryIndex;
use Trama\Tests\Browser\PictureComparison;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * Every story of the gallery is compared with a kept picture, in light and in
 * dark, so that a change of look is noticed. The pictures are in
 * tests/Browser/pictures and are only ever taken inside the browser image:
 * "make screenshots" takes them again when a look changes on purpose.
 */

dataset('stories', function (): array {
    $index = new GalleryIndex;
    $slugs = [];

    foreach ($index->sections() as $stories) {
        foreach ($stories as $story) {
            $slugs[] = $index->slug($story);
        }
    }

    return $slugs;
});

beforeEach(function (): void {
    config()->set('app.debug', true);

    Route::group([], PlainPanel::routes());
});

it('looks the same', function (string $story, string $scheme): void {
    $name = "{$story}-{$scheme}";
    $taken = __DIR__."/Screenshots/{$name}.png";

    $page = visit('/admin/_trama/gallery/'.$story, ['colorScheme' => $scheme]);

    $page->assertNoJavaScriptErrors();
    $page->page()->waitForLoadState('networkidle');
    $page->page()->waitForFunction('document.fonts.status === "loaded"');
    $page->page()->screenshot(fullPage: true, filename: $name);

    $comparison = new PictureComparison(
        keptDirectory: __DIR__.'/pictures',
        failedDirectory: __DIR__.'/Screenshots/changed',
        takeAgain: getenv('TAKE_PICTURES') === '1',
    );

    $difference = $comparison->difference($name, (string) file_get_contents($taken));
    unlink($taken);

    expect($difference)->toBeNull($difference ?? '');
})->with('stories')->with(['light', 'dark']);
