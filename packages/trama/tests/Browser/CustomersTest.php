<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\ServesInDebugMode;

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

    // The views of the demo, as the demo application finds them.
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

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

it('shows at the foot of the customers what happened in the request, once the debug panel is opened', function (): void {
    // The debug panel draws only in debug mode, and the server of these tests answers outside it.
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    // The bar is at the foot, with the request in it, and what it holds is closed.
    // The plugin of the project: the support code of the request, for the person to read out.
    $page->assertSeeIn('.demo-support-code', 'Quote the support code');

    expect($page->script('document.querySelector(".demo-support-code code").innerText'))->toMatch('/^[0-9a-f]{32}$/');

    $page->assertSeeIn('.trama-debug-bar', 'GET /admin/customers')
        ->assertSeeIn('.trama-debug-bar', 'Led here by a redirect')
        ->assertPresent('.trama-debug-bar a[href$="/admin/_trama/gallery"]')
        ->assertMissing('.fi-sidebar-nav a[href*="_trama/gallery"]');

    expect($page->script('getComputedStyle(document.querySelector("#trama-debug-panel")).display'))->toBe('none');

    // The button is in the HTML from the start. It is ready when the script uncovered it.
    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);

    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    // The request of this page: its route, the middleware and what it answered, who is signed in, and the call the table made.
    expect($page->script('document.querySelector("#trama-debug-entries > .trama-debug-entry").innerText'))
        ->toContain('GET /admin/customers')
        ->toContain('App\\Panels\\AdminPanel', 'App\\Customers\\CustomerListPage')
        ->toContain('Trama\\Screen\\Auth\\RequireSession', 'panel', 'Passed')
        ->toContain('ana@example.com')
        ->toContain('CustomerSource', '/customers', '200')
        // And above it, the requests that led here: RequireSession sent the person to the login, and the login, with its call to the API, sent them back.
        ->and($page->script('[...document.querySelectorAll("#trama-debug-entries > .trama-debug-led-here")].map((entry) => entry.innerText).join(" | ")'))
        ->toContain('GET /admin/customers', 'Nobody', 'Redirected to /admin/login', 'Sent to /admin/login by the middleware RequireSession')
        ->toContain('POST /admin/login', '/auth/login', '200', 'Sent to /admin/customers by the login');

    $page->assertNoJavaScriptErrors();

    // The update of a block arrives with the answer of that block, and is one more entry: no request of its own.
    $page->script('window.Livewire.all().find((component) => component.name === "trama-table-block").$wire.$refresh()');
    $page->page()->waitForSelector('#trama-debug-entries .trama-debug-arrived', ['state' => 'attached']);

    expect($page->script('document.querySelector("#trama-debug-entries .trama-debug-arrived").innerText'))->toContain('Update of CustomerTable');

    $page->assertSeeIn('.trama-debug-bar', '1 block update')
        ->assertNoJavaScriptErrors();
});
