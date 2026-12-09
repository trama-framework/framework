<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
 * The filters of the customers of the demo in a real browser, against the
 * demo API: by a part of the name, and by whether the customer is blocked,
 * with "Active" selected when the screen opens. 64 customers, 57 of them
 * active, 7 blocked, 4 with "ada" in their name.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(AdminPanel::routes());
});

/** Signs in on the way to the customers of the demo, and waits for the table to be ready to be used. */
function openTheCustomers(string $address = '/admin/customers', int $width = 1280): mixed
{
    $page = visit($address)
        ->resize($width, 900)
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers');

    untilTheFiltersAreReady($page);

    return $page;
}

/** The row of filters does something only once its script is there, the one of its select included. */
function untilTheFiltersAreReady(mixed $page): void
{
    foreach (range(1, 100) as $try) {
        if ($page->script('window.Livewire !== undefined && document.querySelector("#filter-blocked") !== null && window.Alpine.$data(document.querySelector(".trama-ta-filters")).values !== undefined') === true) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException('The filters of the page never became ready.');
}

/** Waits until the list says this about how many records it has. */
function untilTheListShows(mixed $page, string $overview): void
{
    foreach (range(1, 120) as $try) {
        if (str_contains((string) $page->script('document.querySelector(".fi-pagination-overview, .fi-ta-empty-state-heading")?.innerText ?? ""'), $overview)) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The list never showed [{$overview}]. It shows [".$page->script('document.querySelector(".fi-pagination-overview, .fi-ta-empty-state-heading")?.innerText ?? ""').'].');
}

/**
 * What the row of filters shows and what the address says.
 *
 * @return array{name: string, blocked: string, clear: bool, filters: array<string, string>, query: string}
 */
function filtersSeen(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        (() => {
            const query = new URLSearchParams(window.location.search)

            return {
                name: document.querySelector('#filter-name').value,
                blocked: document.querySelector('#filter-blocked').innerText.trim(),
                clear: document.querySelector('.trama-ta-filters-clear') !== null,
                filters: Object.fromEntries([...query.entries()].filter(([name]) => name.startsWith('filter['))),
                query: [...query.entries()].filter(([name]) => !name.startsWith('filter[')).map(([name, value]) => `${name}=${value}`).join('&'),
            }
        })()
    JS);
}

/** Chooses an option of the filter "Blocked", as a person does. */
function chooseBlocked(mixed $page, string $option): void
{
    $page->click('#filter-blocked');
    $page->click('.trama-ta-filters [role="option"]:has-text("'.$option.'")');
}

/** How many times the server was asked to update a block, so far. */
function updatesAsked(mixed $page): int
{
    // Counted by Livewire as each request leaves: the timing of resources the browser keeps arrives later, and was seen to lag.
    return (int) $page->script('(() => { if (window.__tramaUpdates === undefined) { window.__tramaUpdates = 0; window.Livewire.hook("request", () => { window.__tramaUpdates++ }) } return window.__tramaUpdates })()');
}

it('opens the customers with "Active" selected and "Clear" in sight, and writes it in the address only when "Apply" is pressed', function (): void {
    $page = openTheCustomers();

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 1 to 25 of 57 results')
        ->assertSeeIn('.trama-ta-filters label[for="filter-name"]', 'Name')
        ->assertSeeIn('.trama-ta-filters label[for="filter-blocked"]', 'Blocked')
        ->assertSeeIn('.trama-ta-filters-apply', 'Apply')
        ->assertSeeIn('.trama-ta-filters-clear', 'Clear');

    // The option that comes selected is shown, and is not in the address.
    expect(filtersSeen($page))->toBe(['name' => '', 'blocked' => 'Active', 'clear' => true, 'filters' => [], 'query' => '']);

    // "Apply" with nothing changed: the same list, and the option is now written.
    $asked = updatesAsked($page);
    $page->click('.trama-ta-filters-apply');

    // The list is the same, so the address is what tells that the answer arrived.
    foreach (range(1, 120) as $try) {
        if ($page->script('window.location.search') !== '') {
            break;
        }

        usleep(50_000);
    }

    untilTheListShows($page, 'Showing 1 to 25 of 57 results');

    expect(filtersSeen($page))->toBe(['name' => '', 'blocked' => 'Active', 'clear' => true, 'filters' => ['filter[blocked]' => 'false'], 'query' => ''])
        ->and(updatesAsked($page))->toBe($asked + 1);

    // Once the answer arrived, "Apply" is ready to be pressed again.
    usleep(300_000);

    expect($page->script('[document.querySelector(".trama-ta-filters-apply").classList.contains("fi-disabled"), document.querySelector(".trama-ta-filters-apply").getAttribute("aria-disabled")]'))->toBe([false, null]);

    $page->assertNoJavaScriptErrors();
});

it('asks nothing while a field changes, applies on the button and on Enter, from the first page and with the sort kept', function (): void {
    $page = openTheCustomers('/admin/customers?page=2&sort=name');

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 26 to 50 of 57 results');

    // Typing and choosing ask nothing of the server, and change nothing of the list or of the address.
    $asked = updatesAsked($page);
    $page->type('#filter-name', 'ada');
    chooseBlocked($page, 'Blocked');
    usleep(400_000);

    expect(updatesAsked($page))->toBe($asked)
        ->and(filtersSeen($page))->toBe(['name' => 'ada', 'blocked' => 'Blocked', 'clear' => true, 'filters' => [], 'query' => 'page=2&sort=name']);

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 26 to 50 of 57 results');

    // "Apply": once, with both filters. No blocked customer is called Ada.
    $page->click('.trama-ta-filters-apply');
    untilTheListShows($page, 'No results');

    expect(updatesAsked($page))->toBe($asked + 1)
        // The first page, which the address does not write, and the sort as it was.
        ->and(filtersSeen($page))->toBe(['name' => 'ada', 'blocked' => 'Blocked', 'clear' => true, 'filters' => ['filter[name]' => 'ada', 'filter[blocked]' => 'true'], 'query' => 'sort=name']);

    // Any customer called Ada, by Enter in the text.
    chooseBlocked($page, 'Any');
    $page->keys('#filter-name', 'Enter');
    untilTheListShows($page, 'Showing 1 to 4 of 4 results');

    // The blank of this select is written, because an option of it comes selected.
    expect(filtersSeen($page))->toBe(['name' => 'ada', 'blocked' => 'Any', 'clear' => true, 'filters' => ['filter[name]' => 'ada', 'filter[blocked]' => ''], 'query' => 'sort=name'])
        ->and($page->script('document.querySelector(".fi-ta-table tbody tr:first-child td:first-child").innerText.trim()'))->toBe('Ada Dijkstra')
        ->and($page->script('document.querySelector(".fi-ta-header-cell[aria-sort=ascending]") !== null'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('clears to the whole list, stays cleared through a reload, and goes back and forward through the filters', function (): void {
    $page = openTheCustomers();

    $page->type('#filter-name', 'ada');
    $page->click('.trama-ta-filters-apply');
    untilTheListShows($page, 'Showing 1 to 4 of 4 results');

    // "Clear": every customer, the fields blank, and nothing left to clear.
    $page->click('.trama-ta-filters-clear');
    untilTheListShows($page, 'Showing 1 to 25 of 64 results');

    $cleared = ['name' => '', 'blocked' => 'Any', 'clear' => false, 'filters' => ['filter[blocked]' => ''], 'query' => ''];

    expect(filtersSeen($page))->toBe($cleared);

    // Reloaded: still the whole list.
    $page->page()->reload();
    untilTheFiltersAreReady($page);
    $page->assertSeeIn('.fi-pagination-overview', 'Showing 1 to 25 of 64 results');

    expect(filtersSeen($page))->toBe($cleared);

    // Back: the list filtered by "ada" among the active, with its fields. Each action was one step.
    $page->back();
    untilTheListShows($page, 'Showing 1 to 4 of 4 results');

    expect(filtersSeen($page))->toBe(['name' => 'ada', 'blocked' => 'Active', 'clear' => true, 'filters' => ['filter[name]' => 'ada', 'filter[blocked]' => 'false'], 'query' => '']);

    // Back once more: the screen as it opened, with what comes selected.
    $page->back();
    untilTheListShows($page, 'Showing 1 to 25 of 57 results');

    expect(filtersSeen($page))->toBe(['name' => '', 'blocked' => 'Active', 'clear' => true, 'filters' => [], 'query' => '']);

    // Forward twice: cleared again.
    $page->forward();
    untilTheListShows($page, 'Showing 1 to 4 of 4 results');
    $page->forward();
    untilTheListShows($page, 'Showing 1 to 25 of 64 results');

    expect(filtersSeen($page))->toBe($cleared);

    $page->assertNoJavaScriptErrors();
});

it('says there are no results when a filter matches nobody, with a button that clears the filters', function (): void {
    $page = openTheCustomers();

    $page->type('#filter-name', 'nobody-is-called-this');
    $page->keys('#filter-name', 'Enter');
    untilTheListShows($page, 'No results');

    $page->assertSeeIn('.fi-ta-empty-state', 'No record matches these filters.')
        ->assertSeeIn('.trama-ta-no-results-clear', 'Clear filters')
        ->assertMissing('.fi-ta-table');

    // The filters are still there to be changed.
    expect(filtersSeen($page)['name'])->toBe('nobody-is-called-this');

    $page->click('.trama-ta-no-results-clear');
    untilTheListShows($page, 'Showing 1 to 25 of 64 results');

    expect(filtersSeen($page))->toBe(['name' => '', 'blocked' => 'Any', 'clear' => false, 'filters' => ['filter[blocked]' => ''], 'query' => '']);

    $page->assertNoJavaScriptErrors();
});

it('opens a link with filters on the list it describes', function (): void {
    $page = openTheCustomers('/admin/customers?filter[name]=lovelace&filter[blocked]=true&filter[email]=x');

    untilTheListShows($page, 'Showing');

    expect(filtersSeen($page))->toMatchArray(['name' => 'lovelace', 'blocked' => 'Blocked', 'clear' => true])
        ->and($page->script('[...document.querySelectorAll(".fi-ta-table tbody tr td:first-child")].every((cell) => cell.innerText.includes("Lovelace"))'))->toBeTrue()
        // Dennis Lovelace is blocked, and Ada Lovelace is not.
        ->and($page->script('document.querySelector(".fi-ta-table").innerText'))->toContain('Dennis Lovelace')->not->toContain('Ada Lovelace');
});

it('stacks the filters on a narrow screen, each as wide as the table, with nothing overflowing', function (): void {
    $page = openTheCustomers(width: 390);

    $seen = $page->script(<<<'JS'
        (() => {
            const box = (selector) => document.querySelector(selector).getBoundingClientRect()
            const row = box('.trama-ta-filters'), name = box('#filter-name'), blocked = box('#filter-blocked'), apply = box('.trama-ta-filters-apply')

            return {
                stacked: blocked.top >= name.bottom && apply.top >= blocked.bottom,
                inside: [name, blocked, apply].every((piece) => piece.left >= row.left && piece.right <= row.right + 1),
                fits: document.documentElement.scrollWidth <= window.innerWidth,
            }
        })()
    JS);

    expect($seen)->toBe(['stacked' => true, 'inside' => true, 'fits' => true]);
});
