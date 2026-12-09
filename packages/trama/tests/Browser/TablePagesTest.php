<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Api\Webpage;

/*
 * The lists of the demo in a real browser, against the demo API: the
 * customers, in numbered pages and sortable, and the activity, which the API
 * paginates by cursor. The page and the sort of a list are in the address,
 * so a reload stays where it was and the back button goes back one step of
 * the list.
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

/** Signs in on the way to a page of the demo, on a screen wide enough for the numbers of the pagination. */
function openInTheDemo(string $address): AwaitableWebpage|PendingAwaitablePage|Webpage
{
    $page = visit($address)
        ->resize(1600, 1000)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs(parse_url($address, PHP_URL_PATH));

    whenTheBlocksAreReady($page);

    return $page;
}

/**
 * A click on a table does something only once the script of its block is
 * there, and the page says nothing in its HTML when that happens: the
 * browser is asked until it is so.
 */
function whenTheBlocksAreReady(AwaitableWebpage|PendingAwaitablePage|Webpage $page): void
{
    foreach (range(1, 100) as $try) {
        // A table loads when it is seen: ready once its skeleton gave way to its rows.
        if ($page->script('window.Livewire !== undefined && window.Livewire.all().some((component) => component.name === "trama-table-block") && document.querySelector(".trama-skeleton") === null') === true) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException('The table block of the page never became ready.');
}

function firstRowOf(AwaitableWebpage|PendingAwaitablePage|Webpage $page): string
{
    return (string) $page->script('document.querySelector(".fi-ta-table tbody tr:first-child td:first-child").innerText.trim()');
}

function queryOf(AwaitableWebpage|PendingAwaitablePage|Webpage $page): string
{
    return (string) parse_url($page->url(), PHP_URL_QUERY);
}

it('keeps the page and the sort of the customers in the address, through a reload and the back button', function (): void {
    $page = openInTheDemo('/admin/customers');

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 1 to 25 of 57 results');

    expect(firstRowOf($page))->toBe('Ada Lovelace')->and(queryOf($page))->toBe('');

    // To the second page: the table asks the API for it, and the address says so.
    $page->click('.fi-pagination-items button[aria-label="Go to page 2"]');
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 2"]', ['state' => 'attached']);

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 26 to 50 of 57 results');

    $secondPage = firstRowOf($page);

    expect($secondPage)->not->toBe('Ada Lovelace')->and(queryOf($page))->toBe('page=2');

    // Sorted by name: from the first page, which the address does not write.
    $page->click('.fi-ta-header-cell-sort-btn[wire\\:click*="name"]');
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="ascending"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe('Ada Dijkstra')->and(queryOf($page))->toBe('sort=name');

    // A second click turns the direction, and it is one more step.
    $page->click('.fi-ta-header-cell-sort-btn[wire\\:click*="name"]');
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="descending"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe('Tim Lovelace')->and(queryOf($page))->toBe('sort=name&dir=desc');

    // A third click takes the sort away, and with it the sort and the direction of the address. The back button brings them back.
    $page->click('.fi-ta-header-cell-sort-btn[wire\\:click*="name"]');
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="descending"]', ['state' => 'detached']);

    expect(firstRowOf($page))->toBe('Ada Lovelace')
        ->and(queryOf($page))->toBe('')
        ->and($page->script('document.querySelectorAll(".fi-ta-header-cell-sorted").length'))->toBe(0);

    $page->back();
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="descending"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe('Tim Lovelace')->and(queryOf($page))->toBe('sort=name&dir=desc');

    // Reloading stays there.
    $page->refresh();
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="descending"]', ['state' => 'attached']);
    whenTheBlocksAreReady($page);

    expect(firstRowOf($page))->toBe('Tim Lovelace')->and(queryOf($page))->toBe('sort=name&dir=desc');

    // The back button goes back one step of the list at a time: the direction, the sort, the page.
    $page->back();
    $page->page()->waitForSelector('.fi-ta-header-cell[aria-sort="ascending"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe('Ada Dijkstra')->and(queryOf($page))->toBe('sort=name');

    $page->back();
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 2"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe($secondPage)
        ->and(queryOf($page))->toBe('page=2')
        ->and($page->script('document.querySelectorAll(".fi-ta-header-cell[aria-sort=none]").length'))->toBe(2);

    $page->back();
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 1"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe('Ada Lovelace')->and(queryOf($page))->toBe('');

    // And forward again.
    $page->forward();
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 2"]', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe($secondPage)->and(queryOf($page))->toBe('page=2');

    $page->assertPathIs('/admin/customers')->assertNoJavaScriptErrors();
});

it('opens a link to a page of the customers on that page, sorted as the link says', function (): void {
    $page = openInTheDemo('/admin/customers?page=3&sort=email&dir=desc');

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 51 to 57 of 57 results')
        ->assertPresent('.fi-pagination-item.fi-active button[aria-label="Go to page 3"]')
        ->assertPresent('.fi-ta-header-cell[aria-sort="descending"]')
        ->assertNoJavaScriptErrors();

    expect(queryOf($page))->toBe('page=3&sort=email&dir=desc');
});

it('goes to the next page of the activity and back, a list with previous and next and no numbers', function (): void {
    $page = openInTheDemo('/admin/customers');

    $page->click('.fi-sidebar-nav a[href$="/admin/activity"]')
        ->assertPathIs('/admin/activity')
        ->assertSeeIn('.fi-header-heading', 'Activity')
        ->assertPresent('.fi-sidebar-item.fi-active a[href$="/admin/activity"]')
        ->assertPresent('.fi-pagination.fi-simple')
        ->assertMissing('.fi-pagination-items')
        ->assertMissing('.fi-pagination-overview')
        ->assertMissing('.fi-pagination-previous-btn');

    whenTheBlocksAreReady($page);

    $newest = firstRowOf($page);

    expect($newest)->toBe('Alan Johnson was moved to another group.')
        ->and($page->script('document.querySelectorAll(".fi-ta-table tbody tr").length'))->toBe(20)
        ->and(queryOf($page))->toBe('');

    // The next page: the cursor the API gave goes to the address as it came.
    $page->click('.fi-pagination-next-btn');
    $page->page()->waitForSelector('.fi-pagination-previous-btn', ['state' => 'attached']);

    $older = firstRowOf($page);

    expect($older)->not->toBe($newest)->and(queryOf($page))->toStartWith('cursor=');

    // Reloading stays on that page.
    $page->refresh();
    $page->page()->waitForSelector('.fi-pagination-previous-btn', ['state' => 'attached']);
    whenTheBlocksAreReady($page);

    expect(firstRowOf($page))->toBe($older);

    // Back with the button of the list, which is one more step of the history.
    $page->click('.fi-pagination-previous-btn');
    $page->page()->waitForSelector('.fi-pagination-previous-btn', ['state' => 'detached']);

    expect(firstRowOf($page))->toBe($newest)->and(queryOf($page))->toStartWith('cursor=');

    // And back with the button of the browser, to the page of before.
    $page->back();
    $page->page()->waitForSelector('.fi-pagination-previous-btn', ['state' => 'attached']);

    expect(firstRowOf($page))->toBe($older);

    $page->back();
    $page->page()->waitForSelector('.fi-pagination-previous-btn', ['state' => 'detached']);

    expect(firstRowOf($page))->toBe($newest)->and(queryOf($page))->toBe('');

    $page->assertPathIs('/admin/activity')->assertNoJavaScriptErrors();
});

/**
 * What of the pagination of the customers a person sees at a width of the
 * screen, with the sidebar open, on the second of three pages.
 *
 * @return array{sidebar: bool, total: bool, numbers: bool, buttons: bool, fits: bool, lines: int}
 */
function paginationSeenAt(int $width): array
{
    $page = openInTheDemo('/admin/customers?page=2')->resize($width, 900);

    /** @var array{sidebar: bool, total: bool, numbers: bool, buttons: bool, fits: bool, lines: int} $seen */
    $seen = $page->script(<<<'JS'
        (() => {
            const shown = (selector) => [...document.querySelectorAll(selector)].some((element) => {
                const box = element.getBoundingClientRect()

                return getComputedStyle(element).display !== 'none' && box.width > 0 && box.right > 0 && box.left < window.innerWidth
            })
            const nav = document.querySelector('.fi-pagination')
            // The line a piece is on is told by its middle: pieces of different heights on one line do not start at the same height.
            const tops = [...nav.children].filter((child) => getComputedStyle(child).display !== 'none').map((child) => Math.round((child.getBoundingClientRect().top + child.getBoundingClientRect().bottom) / 40))

            return {
                sidebar: shown('.fi-sidebar-nav'),
                total: shown('.fi-pagination-overview'),
                numbers: shown('.fi-pagination-items'),
                buttons: shown('.fi-pagination-previous-btn') || shown('.fi-pagination-next-btn'),
                fits: nav.scrollWidth <= nav.clientWidth && document.documentElement.scrollWidth <= window.innerWidth,
                lines: new Set(tops).size,
            }
        })()
        JS);

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 26 to 50 of 57 results')->assertNoJavaScriptErrors();

    return $seen;
}

it('shows the numbers and the total of a numbered list at the widths a laptop has, with the sidebar open', function (int $width, int $lines): void {
    expect(paginationSeenAt($width))->toBe(['sidebar' => true, 'total' => true, 'numbers' => true, 'buttons' => false, 'fits' => true, 'lines' => $lines]);
})->with([
    'a wide screen, in one line' => [1440, 1],
    '1280 pixels, in one line' => [1280, 1],
    '1024 pixels, the numbers under the total' => [1024, 2],
]);

it('falls back to previous and next under the total where the numbers do not fit', function (): void {
    // On a telephone the sidebar is out of the way, and how it hides is not what is looked at here.
    expect(paginationSeenAt(390))->toMatchArray(['total' => true, 'numbers' => false, 'buttons' => true, 'fits' => true, 'lines' => 2]);
});

it('goes to another page by its number at 1024 pixels of width', function (): void {
    $page = openInTheDemo('/admin/customers')->resize(1024, 900);

    $page->click('.fi-pagination-items button[aria-label="Go to page 3"]');
    $page->page()->waitForSelector('.fi-pagination-item.fi-active button[aria-label="Go to page 3"]', ['state' => 'attached']);

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 51 to 57 of 57 results');

    expect(queryOf($page))->toBe('page=3');
});
