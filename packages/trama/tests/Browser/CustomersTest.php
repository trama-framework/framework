<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
 * The first screen of the demo in a real browser, against the demo API: the
 * panel of the demo application itself, with its resource, its page and its
 * table, is the one that answers here.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    // The logo and the fonts of the theme of the demo are files of the demo application.
    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));

    Route::middleware('web')->group(AdminPanel::routes());
});

it('asks whoever opens the panel to sign in, welcomes them, and shows the customers from the menu', function (): void {
    $page = visit('/admin');

    // The panel is behind its login, and the address that was asked for goes with it.
    $page->assertPathIs('/admin/login')
        ->assertQueryStringHas('redirectTo', '/admin')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin')
        ->assertSeeIn('.trama-welcome-heading', 'The loom is set.')
        ->assertSee('This panel is running.')
        ->assertPresent('.trama-user-menu-trigger')
        ->assertSeeIn('.fi-sidebar-nav', 'Customers')
        ->assertMissing('.fi-sidebar-item.fi-active')
        ->assertNoJavaScriptErrors();

    $page->click('.fi-sidebar-nav a[href$="/admin/customers"]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-header-heading', 'Customers')
        ->assertPresent('.fi-sidebar-item.fi-active a[href$="/admin/customers"]')
        ->assertPresent('.fi-sidebar-item .fi-icon.fi-size-lg')
        ->assertSeeIn('.fi-ta-table thead', 'Name')
        ->assertSeeIn('.fi-ta-table thead', 'Email')
        ->assertSeeIn('.fi-ta-table thead', 'Group')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'ada.lovelace@example.com')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Retail')
        ->assertNoJavaScriptErrors();

    // The first page of the API, and nothing else: 25 of its 64 customers.
    expect($page->script('document.querySelectorAll(".fi-ta-table tbody tr").length'))->toBe(25);
});

it('sends whoever opens the customers to the login, and back to the customers after signing in', function (): void {
    visit('/admin/customers')
        ->assertPathIs('/admin/login')
        ->assertQueryStringHas('redirectTo', '/admin/customers')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');
});

it('welcomes anybody to the panel that has no login', function (): void {
    Route::middleware('web')->group(AcmePanel::routes());
    Route::getRoutes()->refreshNameLookups();

    $page = visit('/acme');

    $page->assertPathIs('/acme')
        ->assertSeeIn('.trama-welcome-heading', 'The loom is set.')
        ->assertMissing('.trama-user-menu-trigger')
        ->assertNoJavaScriptErrors();
});
