<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\PanelSessions;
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

    // The first page of the API, and nothing else: 25 of the 57 customers that are not blocked, which is how the list opens.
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

    // The table loads after its page, in a request of its own: one update of a block, with the call to the API.
    untilTheBarCounted($page, 1);

    // The page had no problem, so its entry is born folded, and its title says what it is, the time and the calls:
    // none, the table asked for its records as it loaded.
    expect($page->script('document.querySelector("#trama-debug-entries > details.trama-debug-entry").open'))->toBeFalse()
        ->and($page->script('document.querySelector("#trama-debug-entries > details.trama-debug-entry > summary").innerText'))->toMatch('/^GET \/admin\/customers\s+[0-9.,]+ ms, 0 API calls$/')
        ->and($page->script('document.querySelector("#trama-debug-entries .trama-debug-arrived summary").innerText'))->toMatch('/^Update of CustomerTable: load\(\)\s+[0-9.,]+ ms, 1 API call$/');

    // Nothing here had a problem, the request RequireSession sent to the login included: everything is born
    // folded, with no mark, and the button of the top bar unfolds it all.
    expect($page->script('[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry")].map((entry) => entry.open)'))->toBe([false, false, false, false])
        ->and($page->script('document.querySelectorAll("#trama-debug-entries .trama-debug-problem").length'))->toBe(0);

    $page->click('.trama-debug-fold');

    // The request of this page: its route, the middleware and what it answered, who is signed in; and the load of the
    // table, with the call it made.
    expect($page->script('document.querySelector("#trama-debug-entries > .trama-debug-entry").innerText'))
        ->toContain('GET /admin/customers')
        ->toContain('App\\Panels\\AdminPanel', 'App\\Customers\\CustomerListPage')
        ->toContain('Trama\\Screen\\Auth\\RequireSession', 'panel', 'Passed')
        ->toContain('ana@example.com')
        ->and($page->script('document.querySelector("#trama-debug-entries .trama-debug-arrived").innerText'))
        ->toContain('CustomerSource', '/customers', '200')
        // And under it, the requests that led here: RequireSession sent the person to the login, and the login, with its call to the API, sent them back.
        ->and($page->script('[...document.querySelectorAll("#trama-debug-entries > .trama-debug-led-here")].map((entry) => entry.innerText).join(" | ")'))
        ->toContain('GET /admin/customers', 'Nobody', 'Redirected to /admin/login', 'Sent to /admin/login by the middleware RequireSession')
        ->toContain('POST /admin/login', '/auth/login', '200', 'Sent to /admin/customers by the login');

    $page->assertNoJavaScriptErrors();

    // The update of a block arrives with the answer of that block, and is one more entry: no request of its own.
    $page->script('window.Livewire.all().find((component) => component.name === "trama-table-block").$wire.$refresh()');
    untilTheBarCounted($page, 2);

    expect($page->script('document.querySelector("#trama-debug-entries .trama-debug-arrived").innerText'))->toContain('Update of CustomerTable: $refresh()');

    $page->assertSeeIn('.trama-debug-bar', '2 block updates')
        ->assertNoJavaScriptErrors();
});

it('reads a page change and a sort differently in the debug panel, which is closed by its button and with Escape', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1600, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    // The table, as it loaded after its page: the call of its table with its query.
    untilTheBarCounted($page, 1);

    expect($page->script('document.querySelector("#trama-debug-entries .trama-debug-arrived").textContent.replace(/\\s+/g, " ")'))
        ->toContain('Update of CustomerTable: load()', '/customers?blocked=false&page=1&page_size=25');

    // To the second page, with the pointer: the page leaves at its foot the room the open panel takes, so the pagination is never behind it.
    $page->click('.fi-pagination-items button[aria-label="Go to page 2"]');
    untilTheBarCounted($page, 2);
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 2"]', ['state' => 'attached']);

    // Sorted by name.
    // The open panel may cover the head of the table: the button is pressed where it is.
    $page->script('document.querySelector(".fi-ta-header-cell-sort-btn[wire\\\\:click*=name]").click()');
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="ascending"]', ['state' => 'attached']);
    untilTheBarCounted($page, 3);

    $updates = $page->script('[...document.querySelectorAll("#trama-debug-entries .trama-debug-arrived")].map((entry) => entry.textContent.replace(/\\s+/g, " "))');

    // The newest first: the sort, then the page change, then the load.
    expect($updates)->toHaveCount(3)
        ->and($updates[1])->toContain('Update of CustomerTable: goToPage("2")', '/customers?blocked=false&page=2&page_size=25')
        ->not->toContain('sortBy', 'order_by')
        ->and($updates[0])->toContain('Update of CustomerTable: sortBy("name")', '/customers?blocked=false&order_by=name&order_dir=asc&page=1&page_size=25')
        ->not->toContain('goToPage');

    // The whole list, from the top: the last update, the one before it, the page, and what led to it, the oldest last.
    expect($page->script('[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry > summary > span:first-child")].map((title) => title.textContent)'))->toBe([
        'Update of CustomerTable: sortBy("name")',
        'Update of CustomerTable: goToPage("2")',
        'Update of CustomerTable: load()',
        'GET /admin/customers',
        'POST /admin/login',
        'GET /admin/customers',
    ])
        // The updates had no problem: they were born folded.
        ->and($page->script('[...document.querySelectorAll("#trama-debug-entries .trama-debug-arrived details.trama-debug-entry")].map((entry) => entry.open)'))->toBe([false, false, false]);

    // The open panel has its height, the page leaves that room at its foot, and the list of the panel scrolls inside.
    expect($page->script('Math.abs(document.querySelector(".trama-debug").getBoundingClientRect().height - window.innerHeight * 0.7) <= 1'))->toBeTrue()
        ->and($page->script('Math.abs(parseFloat(getComputedStyle(document.body).paddingBottom) - document.querySelector(".trama-debug").getBoundingClientRect().height) <= 1'))->toBeTrue()
        ->and($page->script('getComputedStyle(document.querySelector("#trama-debug-entries")).overflowY'))->toBe('auto');

    // Closed by its button, an X with its name, which the keyboard reaches, and the bar has the focus again.
    $page->script('document.querySelector(".trama-debug-close").focus()');

    expect($page->script('document.activeElement.getAttribute("aria-label")'))->toBe('Close the debug panel')
        ->and($page->script('document.activeElement.getAttribute("title")'))->toBe('Close the debug panel')
        ->and($page->script('document.activeElement.innerText.trim()'))->toBe('')
        ->and($page->script('document.activeElement.querySelector("svg") !== null'))->toBeTrue();

    $page->click('.trama-debug-close');
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'hidden']);

    expect($page->script('getComputedStyle(document.querySelector("#trama-debug-panel")).display'))->toBe('none')
        ->and($page->script('document.activeElement.className'))->toBe('trama-debug-toggle')
        // Closed, the page leaves only the room of the bar.
        ->and($page->script('Math.abs(parseFloat(getComputedStyle(document.body).paddingBottom) - document.querySelector(".trama-debug").getBoundingClientRect().height) <= 1'))->toBeTrue();

    // Open again, and closed with Escape.
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');
    $page->keys('.trama-debug-close', 'Escape');
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'hidden']);

    expect($page->script('getComputedStyle(document.querySelector("#trama-debug-panel")).display'))->toBe('none');

    $page->assertNoJavaScriptErrors();
});

/**
 * Waits until the bar of the debug panel counted that many updates of blocks:
 * an update arrives with the answer of its block, some time after the click.
 */
function untilTheBarCounted(mixed $page, int $updates): void
{
    foreach (range(1, 200) as $try) {
        if ($page->script('window.Alpine.$data(document.querySelector(".trama-debug")).updates') >= $updates) {
            return;
        }

        usleep(25_000);
    }

    throw new LogicException("The debug panel never counted {$updates} updates of blocks.");
}

it('keeps the last fifty updates of blocks in the page, and says how many left', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    $refresh = static function (int $time) use ($page): void {
        $page->script('window.Livewire.all().find((component) => component.name === "trama-table-block").$wire.$refresh() && null');
        untilTheBarCounted($page, $time);
    };

    // Fifty updates: all of them are in the page, and none left.
    array_map($refresh, range(1, 50));

    expect($page->script('document.querySelectorAll("#trama-debug-entries .trama-debug-arrived").length'))->toBe(50)
        ->and($page->script('getComputedStyle(document.querySelector(".trama-debug-left")).display'))->toBe('none');

    // The oldest update is the lowest of the updates.
    $oldest = '[...document.querySelectorAll("#trama-debug-entries .trama-debug-arrived")].at(-1).querySelector("dd").textContent';
    $first = $page->script($oldest);

    // Three more: the three oldest leave the page, with what carried them, and the panel says so.
    array_map($refresh, range(51, 53));

    $page->assertSeeIn('.trama-debug-left', '3 older block updates left the page. The last 50 are kept.')
        ->assertSeeIn('.trama-debug-bar', '53 block updates');

    expect($page->script('document.querySelectorAll("#trama-debug-entries .trama-debug-arrived").length'))->toBe(50)
        ->and($page->script('document.querySelectorAll("template[data-trama-debug-update]").length'))->toBe(50)
        // The oldest that is left is not the first that arrived.
        ->and($page->script($oldest))->not->toBe($first)
        // The notice is the last line of the list, under every entry, and no longer in the top bar.
        ->and($page->script('document.querySelector("#trama-debug-entries").lastElementChild.className'))->toBe('trama-debug-left')
        ->and($page->script('document.querySelector(".trama-debug-panel-head .trama-debug-left")'))->toBeNull();

    $page->assertNoJavaScriptErrors();
});

/** The height of the open debug panel as a share of the window, as the browser draws it. */
function shareOfTheWindow(mixed $page): float
{
    return (float) $page->script('document.querySelector(".trama-debug").getBoundingClientRect().height / window.innerHeight * 100');
}

/** The height the bar says it has, to its script and to a screen reader, and the one the browser remembers. */
function heightSaid(mixed $page): array
{
    return (array) $page->script('[window.Alpine.$data(document.querySelector(".trama-debug")).height, Number(document.querySelector(".trama-debug-handle").getAttribute("aria-valuenow")), Number(window.localStorage.getItem("trama-debug-height"))]');
}

it('changes the height of the open debug panel by dragging its top bar, with the arrows and with a double click, and remembers it', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    // It starts at 70% of the window, and its bar says so: a separator that can be moved.
    expect(round(shareOfTheWindow($page)))->toBe(70.0)
        ->and($page->script('["role", "aria-orientation", "aria-valuenow", "aria-valuemin", "aria-valuemax", "tabindex"].map((name) => document.querySelector(".trama-debug-handle").getAttribute(name))'))
        ->toBe(['separator', 'horizontal', '70', '13', '90', '0'])
        ->and($page->script('getComputedStyle(document.querySelector(".trama-debug-panel-head")).userSelect'))->toBe('none');

    // Dragged up to the filters of the table: the bar follows the pointer, and the panel is taller.
    $page->drag('.trama-debug-handle', '.trama-ta-filters');

    $dragged = shareOfTheWindow($page);

    expect($dragged)->toBeGreaterThan(72.0)->toBeLessThan(90.0)
        ->and($page->script('Math.abs((document.querySelector(".trama-debug-handle").getBoundingClientRect().top + document.querySelector(".trama-debug-handle").getBoundingClientRect().bottom) / 2 - (document.querySelector(".trama-ta-filters").getBoundingClientRect().top + document.querySelector(".trama-ta-filters").getBoundingClientRect().bottom) / 2) <= 12'))->toBeTrue()
        ->and(heightSaid($page))->toBe([(int) round($dragged), (int) round($dragged), (int) round($dragged)])
        // Nothing was selected by the drag, and the page still leaves the room the panel takes.
        ->and($page->script('window.getSelection().toString()'))->toBe('')
        ->and($page->script('Math.abs(parseFloat(getComputedStyle(document.body).paddingBottom) - document.querySelector(".trama-debug").getBoundingClientRect().height) <= 1'))->toBeTrue();

    // It survives a reload: the browser remembered it, and nothing was sent to the server for that.
    $page->page()->reload();
    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    expect(round(shareOfTheWindow($page)))->toBe(round($dragged));

    // Dragged past the top of the window: never more than 90%.
    $page->drag('.trama-debug-handle', '.fi-topbar');

    expect(round(shareOfTheWindow($page)))->toBe(90.0)->and(heightSaid($page))->toBe([90, 90, 90]);

    // Dragged down to the bar at the foot: never less than a few lines.
    $page->drag('.trama-debug-handle', '.trama-debug-toggle');

    expect(heightSaid($page))->toBe([13, 13, 13])
        ->and($page->script('document.querySelector(".trama-debug").getBoundingClientRect().height'))->toBeGreaterThanOrEqual(128)->toBeLessThanOrEqual(131);

    // The arrows, with the focus on the bar.
    $page->keys('.trama-debug-handle', 'ArrowUp');
    $page->keys('.trama-debug-handle', 'ArrowUp');

    expect(heightSaid($page))->toBe([17, 17, 17])->and(round(shareOfTheWindow($page)))->toBe(17.0);

    $page->keys('.trama-debug-handle', 'ArrowDown');

    expect(heightSaid($page))->toBe([15, 15, 15]);

    // A click on a button of the bar is not a drag, and changes no height.
    $page->click('.trama-debug-fold');

    expect(heightSaid($page))->toBe([15, 15, 15]);

    // A double click puts it back.
    $page->page()->locator('.trama-debug-handle')->dblclick();

    expect(heightSaid($page))->toBe([70, 70, 70])->and(round(shareOfTheWindow($page)))->toBe(70.0);

    $page->assertNoJavaScriptErrors();
});

it('folds and unfolds every entry of the debug panel at once, with one button that is an icon', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    // The table loaded after its page: its load is one more entry.
    untilTheBarCounted($page, 1);

    $open = '[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry")].map((entry) => entry.open)';
    $button = '["aria-label", "title"].map((name) => document.querySelector(".trama-debug-fold").getAttribute(name))';

    // The load of the table, the page, the login and the request a middleware sent to the login had no problem: all are born folded,
    // so the button offers to unfold. The buttons of the bar are icons, with a name and no text.
    expect($page->script($open))->toBe([false, false, false, false])
        ->and($page->script($button))->toBe(['Unfold every entry', 'Unfold every entry'])
        ->and($page->script('[...document.querySelectorAll(".trama-debug-panel-head button")].map((button) => [button.innerText.trim(), button.querySelectorAll("svg").length > 0])'))->toBe([['', true], ['', true]])
        ->and($page->script('document.querySelectorAll(".trama-debug-buttons .trama-debug-separator").length'))->toBe(1);

    $page->click('.trama-debug-fold');

    expect($page->script($open))->toBe([true, true, true, true])
        ->and($page->script($button))->toBe(['Fold every entry', 'Fold every entry']);

    $page->click('.trama-debug-fold');

    expect($page->script($open))->toBe([false, false, false, false])
        ->and($page->script($button))->toBe(['Unfold every entry', 'Unfold every entry']);

    $page->click('.trama-debug-fold');

    expect($page->script($open))->toBe([true, true, true, true])
        ->and($page->script($button))->toBe(['Fold every entry', 'Fold every entry']);

    // The button always offers what does something: with every entry folded by hand, it offers to unfold.
    foreach (range(1, 4) as $entry) {
        $page->click('#trama-debug-entries details.trama-debug-entry[open] > summary.trama-debug-entry-title >> nth=0');
    }

    // The bar hears of an entry folded by hand a moment after the click.
    $page->page()->waitForSelector('.trama-debug-fold[aria-label="Unfold every entry"]', ['state' => 'attached']);

    expect($page->script($open))->toBe([false, false, false, false])
        ->and($page->script($button))->toBe(['Unfold every entry', 'Unfold every entry']);

    // And an update that arrives folded changes nothing of that.
    $page->script('window.Livewire.all().find((component) => component.name === "trama-table-block").$wire.$refresh() && null');
    untilTheBarCounted($page, 1);

    expect($page->script($open))->toBe([false, false, false, false])
        ->and($page->script($button))->toBe(['Unfold every entry', 'Unfold every entry']);

    $page->assertNoJavaScriptErrors();
});

it('opens and closes the debug panel with a click anywhere on its bar at the foot, and a link or a button of the bar does only what it does', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);

    $state = '[window.Alpine.$data(document.querySelector(".trama-debug")).open, document.querySelector(".trama-debug-toggle").getAttribute("aria-expanded"), getComputedStyle(document.querySelector("#trama-debug-panel")).display !== "none"]';
    $emptyPart = ['position' => ['x' => 900, 'y' => 18]];

    // The empty part of the bar is under the pointer, says it can be clicked, and is no second button.
    expect($page->script('document.elementFromPoint(900, window.innerHeight - 18).className'))->toBe('trama-debug-bar')
        ->and($page->script('getComputedStyle(document.querySelector(".trama-debug-bar")).cursor'))->toBe('pointer')
        ->and($page->script('["role", "tabindex", "aria-expanded"].map((name) => document.querySelector(".trama-debug-bar").getAttribute(name))'))->toBe([null, null, null])
        ->and($page->script($state))->toBe([false, 'false', false]);

    // A click on it opens, and one more closes.
    $page->page()->locator('.trama-debug-bar')->click($emptyPart);
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'visible']);

    expect($page->script($state))->toBe([true, 'true', true]);

    $page->page()->locator('.trama-debug-bar')->click($emptyPart);
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'hidden']);

    expect($page->script($state))->toBe([false, 'false', false]);

    // The Debug button toggles once for each click, not twice.
    $page->click('.trama-debug-toggle');
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'visible']);

    expect($page->script($state))->toBe([true, 'true', true]);

    $page->click('.trama-debug-toggle');
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'hidden']);

    expect($page->script($state))->toBe([false, 'false', false]);

    // Text of the bar selected by dragging over it is not a click.
    $page->drag('.trama-debug-bar-title', '.trama-debug-bar-led');

    expect($page->script('window.getSelection().toString() !== ""'))->toBeTrue()
        ->and($page->script($state))->toBe([false, 'false', false]);

    $page->script('window.getSelection().removeAllRanges()');

    // The Gallery link does not open the panel: held on this page for a moment, to see it.
    $page->script('document.querySelector(".trama-debug-gallery").addEventListener("click", (event) => event.preventDefault(), { once: true })');
    $page->click('.trama-debug-gallery');

    expect($page->script($state))->toBe([false, 'false', false]);

    // With the panel open, its top bar is as it was: a single click on it does not close, a drag changes the height, and its buttons work.
    $page->page()->locator('.trama-debug-bar')->click($emptyPart);
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'visible']);

    $page->click('.trama-debug-handle');

    expect($page->script($state))->toBe([true, 'true', true]);

    $page->drag('.trama-debug-handle', '.trama-ta-filters');

    expect($page->script($state))->toBe([true, 'true', true])
        ->and($page->script('window.Alpine.$data(document.querySelector(".trama-debug")).height'))->toBeGreaterThan(72)->toBeLessThan(90);

    untilTheBarCounted($page, 1);
    $open = '[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry")].map((entry) => entry.open)';

    $page->click('.trama-debug-fold');

    expect($page->script($open))->toBe([true, true, true, true])->and($page->script($state))->toBe([true, 'true', true]);

    $page->click('.trama-debug-fold');

    expect($page->script($open))->toBe([false, false, false, false]);

    $page->click('.trama-debug-close');
    $page->page()->waitForSelector('#trama-debug-panel', ['state' => 'hidden']);

    expect($page->script($state))->toBe([false, 'false', false]);

    // And the Gallery link still goes to the gallery.
    $page->click('.trama-debug-gallery')->assertPathBeginsWith('/admin/_trama/gallery');

    $page->assertNoJavaScriptErrors();
});

it('does not move what is being read in the debug panel when an update of a block arrives at the top', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    $refresh = static function (int $time) use ($page): void {
        $page->script('window.Livewire.all().find((component) => component.name === "trama-table-block").$wire.$refresh() && null');
        untilTheBarCounted($page, $time);
    };

    // At the top of the list, the newest is what is seen: nothing is moved.
    $refresh(1);

    expect($page->script('document.querySelector("#trama-debug-entries").scrollTop'))->toBe(0);

    // Every entry unfolded, so the list is long, and the person scrolls down to read the page that opened.
    $page->click('.trama-debug-fold');
    $page->script('document.querySelector("#trama-debug-entries > details.trama-debug-entry").scrollIntoView({ block: "start" })');

    $read = 'Math.round(document.querySelector("#trama-debug-entries > details.trama-debug-entry").getBoundingClientRect().top)';
    $scrolled = 'Math.round(document.querySelector("#trama-debug-entries").scrollTop)';

    $before = [$page->script($read), $page->script($scrolled)];

    expect($before[1])->toBeGreaterThan(100);

    // Two more updates arrive at the top.
    $refresh(2);
    $refresh(3);

    // What was being read is where it was, and the list was moved by the room the two new entries took.
    expect(abs($page->script($read) - $before[0]))->toBeLessThanOrEqual(1)
        ->and($page->script($scrolled))->toBeGreaterThan($before[1] + 40)
        ->and($page->script('document.querySelectorAll("#trama-debug-entries .trama-debug-arrived").length'))->toBe(3);

    $page->assertNoJavaScriptErrors();
});

/** The contrast, as WCAG counts it, of the text of an element against the ground of the sidebar. */
function contrastInTheSidebar(mixed $page, string $selector): float
{
    return (float) $page->script(<<<JS
        (() => {
            const channels = (colour) => {
                const canvas = document.createElement('canvas').getContext('2d')
                canvas.fillStyle = colour
                canvas.fillRect(0, 0, 1, 1)
                return [...canvas.getImageData(0, 0, 1, 1).data].slice(0, 3)
            }
            const light = (colour) => {
                const [red, green, blue] = channels(colour).map((value) => value / 255).map((value) => value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)
                return 0.2126 * red + 0.7152 * green + 0.0722 * blue
            }
            const text = light(getComputedStyle(document.querySelector('{$selector}')).color)
            const ground = light(getComputedStyle(document.querySelector('#fi-main-sidebar')).backgroundColor)
            return (Math.max(text, ground) + 0.05) / (Math.min(text, ground) + 0.05)
        })()
    JS);
}

it('shows the support code at the foot of the sidebar of the demo, whole, in view and readable, and inside the drawer on a narrow screen', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1280, 900)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $inside = <<<'JS'
        (() => {
            const box = (selector) => document.querySelector(selector).getBoundingClientRect()
            const sidebar = box('#fi-main-sidebar'), foot = box('.trama-sidebar-footer'), code = box('.demo-support-code code'), menu = box('.fi-sidebar-nav'), debug = box('.trama-debug')
            return [
                document.querySelector('#fi-main-sidebar .trama-sidebar-footer .demo-support-code') !== null,
                // Under the menu, and all of it inside the sidebar: nothing cut at either side.
                foot.top >= menu.bottom - 1,
                code.left >= sidebar.left && code.right <= sidebar.right,
                document.querySelector('.demo-support-code code').scrollWidth <= document.querySelector('.demo-support-code code').clientWidth,
                // In view, above the bar of the debug panel.
                foot.bottom <= debug.top + 1 && foot.top >= 0,
            ]
        })()
    JS;

    // On a wide screen: under the menu, in the sidebar, in view.
    $page->assertSeeIn('#fi-main-sidebar .trama-sidebar-footer', 'Need help? Quote the support code');

    expect($page->script($inside))->toBe([true, true, true, true, true])
        ->and($page->script('document.querySelector(".demo-support-code code").innerText'))->toMatch('/^[0-9a-f]{32}$/')
        // It is no longer at the foot of the page.
        ->and($page->script('document.querySelector(".trama-plugin-footers .demo-support-code")'))->toBeNull()
        ->and(contrastInTheSidebar($page, '.demo-support-code'))->toBeGreaterThanOrEqual(4.5)
        ->and(contrastInTheSidebar($page, '.demo-support-code code'))->toBeGreaterThanOrEqual(4.5);

    // With the debug panel open, the foot of the sidebar is still above it.
    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');

    expect($page->script($inside))->toBe([true, true, true, true, true]);

    $page->click('.trama-debug-close');

    // On a narrow screen the sidebar is a drawer: closed, the code is out of sight.
    $page->resize(390, 844);
    $page->page()->waitForSelector('.fi-topbar-open-sidebar-btn', ['state' => 'visible']);

    $outOfSight = false;

    // The drawer slides away when the screen gets narrow: it is asked until it is gone.
    foreach (range(1, 80) as $try) {
        if ($outOfSight = $page->script('document.querySelector(".demo-support-code").getBoundingClientRect().right <= 0') === true) {
            break;
        }

        usleep(25_000);
    }

    expect($outOfSight)->toBeTrue();

    // Open, it is inside the drawer, whole.
    $page->click('.fi-topbar-open-sidebar-btn');
    $page->page()->waitForSelector('#fi-main-sidebar.fi-sidebar-open', ['state' => 'visible']);
    usleep(400_000);

    $page->assertSeeIn('#fi-main-sidebar .trama-sidebar-footer', 'Need help? Quote the support code');

    expect($page->script($inside))->toBe([true, true, true, true, true])
        ->and(contrastInTheSidebar($page, '.demo-support-code'))->toBeGreaterThanOrEqual(4.5)
        ->and(contrastInTheSidebar($page, '.demo-support-code code'))->toBeGreaterThanOrEqual(4.5);

    $page->assertNoJavaScriptErrors();
});

/** What the cell "Answer" of the first call of the table says, in its load after the page, in sight and unfolded, once its entry is open. */
function answerOfTheFirstCall(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        (() => {
            const calls = [...document.querySelectorAll('#trama-debug-entries .trama-debug-arrived details.trama-debug-section')].find((part) => part.querySelector('summary').textContent === 'API calls')
            const position = [...calls.querySelectorAll('thead th')].findIndex((heading) => heading.textContent === 'Answer')
            const answer = calls.querySelectorAll('tbody tr:first-child td')[position].querySelector('details')
            const inSight = answer.querySelector('summary').innerText.trim()
            const hidden = !answer.open

            answer.open = true

            return [inSight, hidden, [...answer.querySelectorAll('div')].map((line) => line.innerText.trim())]
        })()
    JS);
}

it('shows what the API answered to the list of the customers: how many records and their size in sight, the rest folded, and no value of a record', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/customers')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');
    untilTheBarCounted($page, 1);
    $page->click('#trama-debug-entries .trama-debug-arrived summary.trama-debug-entry-title');

    [$inSight, $folded, $lines] = answerOfTheFirstCall($page);

    expect($inSight)->toMatch('/^25 records, [0-9.]+ KB$/')
        ->and($folded)->toBeTrue()
        ->and($lines[0])->toBe('Records: 25')
        ->and($lines[1])->toBe('Pagination: page 1 of 3, 25 a page, 57 in all')
        ->and($lines[2])->toStartWith('Fields: id, ')->toContain('name', 'email')
        ->and($lines[3])->toStartWith('Can: ')
        ->and($lines[4])->toMatch('/^Size: [0-9,]+ bytes$/')
        // The names of the fields, never what is in them: the table shows Ada, the panel does not.
        ->and($page->script('document.querySelector("#trama-debug-entries").textContent'))->not->toContain('Ada Lovelace', 'ada.lovelace@example.com');

    $page->assertNoJavaScriptErrors();
});

it('shows what the API answered to the activity, a list paginated by cursor', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = visit('/admin/activity')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/activity')
        ->assertSee('Activity');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');
    untilTheBarCounted($page, 1);
    $page->click('#trama-debug-entries .trama-debug-arrived summary.trama-debug-entry-title');

    [$inSight, $folded, $lines] = answerOfTheFirstCall($page);

    expect($inSight)->toMatch('/^20 records, [0-9.]+ KB$/')
        ->and($folded)->toBeTrue()
        ->and($lines[0])->toBe('Records: 20')
        ->and($lines[1])->toBe('Pagination: by cursor, 20 a page, a next page, no previous page')
        ->and($lines[2])->toStartWith('Fields: ');

    $page->assertNoJavaScriptErrors();
});

it('marks the request of a person whose session had expired, on the page they reach after signing in again', function (): void {
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    // No clock is waited on: an address of this test alone makes the session of the person end a minute ago.
    Route::middleware('web')->get('/expire-the-session', function (Request $request, PanelSessions $sessions): string {
        $session = $sessions->of($request, 'admin');

        if ($session !== null) {
            $sessions->put($request, 'admin', new Session($session->token, Authenticator::now()->modify('-1 minute'), $session->user, $session->scopes));
        }

        return $session === null ? 'Nobody was signed in.' : 'The session expired.';
    });

    $page = visit('/admin/customers')
        ->resize(1280, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->navigate('/expire-the-session')->assertSee('The session expired.');

    // The page is asked again: the session is over, so the login, and the person signs in again.
    $page->navigate('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->page()->waitForSelector('.trama-debug-toggle:not([x-cloak])', ['state' => 'attached']);
    $page->click('.trama-debug-toggle')->assertVisible('#trama-debug-panel');
    untilTheBarCounted($page, 1);

    $entries = $page->script(<<<'JS'
        [...document.querySelectorAll('#trama-debug-entries details.trama-debug-entry')].map((entry) => [
            entry.querySelector('summary > span:first-child').textContent,
            entry.open,
            entry.querySelector('summary .trama-debug-problem')?.getAttribute('aria-label') ?? null,
        ])
    JS);

    // The load of the table, the page and the login are folded, with no mark. The request whose session had expired is unfolded, and says why.
    expect($entries)->toBe([
        ['Update of CustomerTable: load()', false, null],
        ['GET /admin/customers', false, null],
        ['POST /admin/login', false, null],
        ['GET /admin/customers', true, 'The session ended: the token expired'],
    ])
        ->and($page->script('document.querySelector(".trama-debug-led-here details.trama-debug-entry[open] .trama-debug-facts").innerText'))->toContain('Nobody. The session ended: the token expired');

    $page->assertVisible('.trama-debug-led-here details.trama-debug-entry[open] .trama-debug-problem')
        ->assertNoJavaScriptErrors();
});
