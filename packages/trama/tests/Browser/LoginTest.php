<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Browser\PictureComparison;
use Trama\Tests\Fixtures\Auth\ClosedPanel;

/*
 * The login of a panel in a real browser, against the demo API: how the page
 * looks, and a person signing in, being refused, and signing out.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');

    // The attempts of a login are counted in this cache, which is a folder the
    // other tests and the run before this one write to as well.
    Cache::flush();

    Route::middleware('web')->group(ClosedPanel::routes());
});

it('looks the same', function (string $scheme): void {
    $name = "login-{$scheme}";
    $taken = __DIR__."/Screenshots/{$name}.png";

    $page = visit('/closed/login', ['colorScheme' => $scheme]);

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
})->with(['light', 'dark']);

it('refuses a wrong password, then signs the person in and out', function (): void {
    $page = visit('/closed');

    $page->assertPathIs('/closed/login')
        ->assertSee('Sign in')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'not-the-password')
        ->click('button[type=submit]')
        ->assertPathIs('/closed/login')
        ->assertSee('The email or the password is not correct.')
        ->assertValue('#email', 'ana@example.com')
        ->assertValue('#password', '');

    $page->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/closed')
        ->assertPresent('.trama-user-menu-trigger');

    // The menu is opened by a script, and the scripts of a panel start after the
    // page is drawn: a click that arrives before that does nothing. The button
    // is in the HTML from the start, so being there is not being ready. What
    // says the script reached the menu is that it uncovered the panel of it.
    $page->page()->waitForSelector('.fi-user-menu .fi-dropdown-panel:not([x-cloak])', ['state' => 'attached']);

    $page->click('.trama-user-menu-trigger')
        ->assertSee('Ana Souza')
        ->assertSee('ana@example.com')
        ->click('.trama-user-menu-sign-out')
        ->assertPathIs('/closed/login');

    visit('/closed')->assertPathIs('/closed/login');
});
