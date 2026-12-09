<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Displays\DisplaysPanel;

/*
 * A display in a real browser, against the demo API, on a fixture page: the
 * demo has no page with a display yet. Its values stand side by side while
 * they fit, and one a line on a narrow screen, the large ones still readable.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(DisplaysPanel::routes());
});

/**
 * Where each value of the display is, and whether it fits its place.
 *
 * @return array{rows: int, fits: bool, labelsAbove: bool}
 */
function displayLaidOut(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        (() => {
            const values = [...document.querySelectorAll('.trama-display-value')]
            const tops = new Set(values.map((value) => Math.round(value.getBoundingClientRect().top)))

            return {
                rows: tops.size,
                fits: document.documentElement.scrollWidth <= window.innerWidth
                    && values.every((value) => value.querySelector('.trama-display-text').scrollWidth <= value.getBoundingClientRect().width + 1),
                labelsAbove: values.every((value) => value.querySelector('dt').getBoundingClientRect().bottom <= value.querySelector('dd').getBoundingClientRect().top + 1),
            }
        })()
    JS);
}

it('stands the values side by side on a wide screen and one a line on a narrow one, each with its label above it', function (): void {
    $page = visit('/displays/card')
        ->resize(1280, 900)
        ->assertPathIs('/displays/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/displays/card')
        ->assertSeeIn('.trama-display', 'Ada Lovelace')
        ->assertSeeIn('.trama-display', 'Lisbon');

    $wide = displayLaidOut($page);

    expect($wide['rows'])->toBeLessThan(6)
        ->and($wide['fits'])->toBeTrue()
        ->and($wide['labelsAbove'])->toBeTrue();

    $page->resize(390, 844);
    usleep(300_000);

    expect(displayLaidOut($page))->toBe(['rows' => 6, 'fits' => true, 'labelsAbove' => true])
        // The large value is still readable: as large as it was, and whole.
        ->and($page->script('parseFloat(getComputedStyle(document.querySelector(".trama-display-size-large")).fontSize)'))->toBe(24);

    $page->assertNoJavaScriptErrors();
});
