<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;

/*
 * Tables that say their choices in config(), in a real browser, against the
 * demo API: filters that apply as they change, a select whose options come
 * from a source with the first one chosen, a select that searches its own
 * list, and a short table with no way to another page. 64 customers, 7 of
 * them blocked, 16 in the first group.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());
});

/** Signs in on the way to a page of the panel, and waits for its filters to be ready to be used. */
function openConfigured(string $address): mixed
{
    $page = visit($address)
        ->resize(1280, 900)
        ->assertPathIs('/configured/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs((string) parse_url($address, PHP_URL_PATH));

    foreach (range(1, 100) as $try) {
        if ($page->script('window.Livewire !== undefined && window.Livewire.all().some((component) => component.name === "trama-table-block") && (document.querySelector(".trama-ta-filters") === null || window.Alpine.$data(document.querySelector(".trama-ta-filters")).values !== undefined)') === true) {
            return $page;
        }

        usleep(50_000);
    }

    throw new LogicException('The table of the page never became ready.');
}

/** How many times the server was asked to update a block, so far. */
function updatesSoFar(mixed $page): int
{
    // Counted by Livewire as each request leaves: the timing of resources the browser keeps arrives later, and was seen to lag.
    return (int) $page->script('(() => { if (window.__tramaUpdates === undefined) { window.__tramaUpdates = 0; window.Livewire.hook("request", () => { window.__tramaUpdates++ }) } return window.__tramaUpdates })()');
}

/** Waits until the list says this. */
function untilItShows(mixed $page, string $text): void
{
    foreach (range(1, 120) as $try) {
        if (str_contains((string) $page->script('document.querySelector(".fi-pagination-overview, .fi-ta-empty-state-heading")?.innerText ?? ""'), $text)) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The list never showed [{$text}]. It shows [".$page->script('document.querySelector(".fi-pagination-overview, .fi-ta-empty-state-heading")?.innerText ?? ""').'].');
}

/** @return array<string, string> the filters the address says */
function filtersOfTheAddress(mixed $page): array
{
    return (array) $page->script('Object.fromEntries([...new URLSearchParams(window.location.search).entries()].filter(([name]) => name.startsWith("filter[")))');
}

it('applies a select as soon as an option is chosen, once, as one step of the history, with no "Apply"', function (): void {
    $page = openConfigured('/configured/changing');

    $page->assertSeeIn('.fi-pagination-overview', 'Showing 1 to 5 of 64 results')
        ->assertMissing('.trama-ta-filters-apply');

    $asked = updatesSoFar($page);

    $page->click('#filter-blocked');
    $page->click('.trama-ta-filters [role="option"]:has-text("Blocked")');
    untilItShows($page, 'of 7 results');

    // Leaving the select afterwards asks nothing more: one change, one call.
    $page->click('.fi-header-heading');
    usleep(500_000);

    expect(updatesSoFar($page))->toBe($asked + 1)
        ->and(filtersOfTheAddress($page))->toBe(['filter[blocked]' => 'true']);

    // Back: the whole list, and the field with it.
    $page->back();
    untilItShows($page, 'of 64 results');

    expect($page->script('document.querySelector("#filter-blocked").innerText.trim()'))->toBe('Any');

    $page->assertNoJavaScriptErrors();
});

it('applies a text on Enter and when the person leaves it, never for each key, and not twice for one change', function (): void {
    $page = openConfigured('/configured/changing');

    $asked = updatesSoFar($page);

    $page->type('#filter-name', 'ada');
    usleep(400_000);

    expect(updatesSoFar($page))->toBe($asked);

    // Leaving the field applies it.
    $page->click('.fi-header-heading');
    untilItShows($page, 'of 4 results');

    expect(updatesSoFar($page))->toBe($asked + 1)
        ->and(filtersOfTheAddress($page))->toBe(['filter[name]' => 'ada']);

    // Enter with nothing changed asks nothing. A change and Enter asks once, and leaving after it nothing more.
    $page->keys('#filter-name', 'Enter');
    usleep(400_000);

    expect(updatesSoFar($page))->toBe($asked + 1);

    $page->type('#filter-name', 'lovelace');
    $page->keys('#filter-name', 'Enter');
    untilItShows($page, 'of 8 results');

    // In the field again, and out of it with nothing changed: nothing is asked.
    $page->script('document.querySelector("#filter-name").focus()');
    $page->click('.fi-header-heading');
    usleep(500_000);

    expect(updatesSoFar($page))->toBe($asked + 2)
        ->and(filtersOfTheAddress($page))->toBe(['filter[name]' => 'lovelace']);

    $page->assertNoJavaScriptErrors();
});

it('searches inside the list of a select, in the browser, and asks nothing for it', function (): void {
    $page = openConfigured('/configured/changing');

    $asked = updatesSoFar($page);

    $page->click('#filter-blocked');
    $page->type('.trama-ta-filters .fi-select-input-search-ctn input', 'act');
    usleep(300_000);

    expect($page->script('[...document.querySelectorAll(".trama-ta-filters [role=option]")].filter((option) => option.offsetParent !== null).map((option) => option.innerText.trim())'))->toBe(['Active'])
        ->and(updatesSoFar($page))->toBe($asked);

    // Enter in the search chooses the option, and the choice applies.
    $page->keys('.trama-ta-filters .fi-select-input-search-ctn input', 'Enter');
    untilItShows($page, 'of 57 results');

    expect(filtersOfTheAddress($page))->toBe(['filter[blocked]' => 'false']);

    $page->assertNoJavaScriptErrors();
});

it('opens with the first option a source answered, clears to every record, and stays cleared through a reload', function (): void {
    $page = openConfigured('/configured/grouped');

    untilItShows($page, 'Showing 1 to 5 of 16 results');

    expect($page->script('document.querySelector("#filter-group").innerText.trim()'))->toBe('Retail')
        ->and(filtersOfTheAddress($page))->toBe([]);

    $page->click('.trama-ta-filters-clear');
    untilItShows($page, 'Showing 1 to 5 of 64 results');

    expect(filtersOfTheAddress($page))->toBe(['filter[group]' => ''])
        ->and($page->script('document.querySelector("#filter-group").innerText.trim()'))->toBe('Any');

    $page->page()->reload();
    untilItShows($page, 'Showing 1 to 5 of 64 results');

    expect($page->script('document.querySelector("#filter-group").innerText.trim()'))->toBe('Any');

    // Another group, chosen in its list: applied as it changes.
    $page->click('#filter-group');
    $page->click('.trama-ta-filters [role="option"]:has-text("Workshop")');

    foreach (range(1, 120) as $try) {
        if (filtersOfTheAddress($page) !== ['filter[group]' => '']) {
            break;
        }

        usleep(50_000);
    }

    expect(filtersOfTheAddress($page))->toBe(['filter[group]' => '3']);

    $page->assertNoJavaScriptErrors();
});

it('shows the first page of a table without controls, and no way to another', function (): void {
    $page = openConfigured('/configured/short?page=3');

    expect($page->script('document.querySelectorAll(".fi-ta-table tbody tr").length'))->toBe(6)
        ->and($page->script('document.querySelector(".fi-ta-table tbody tr td").innerText.trim()'))->toBe('Ada Lovelace')
        ->and($page->script('document.querySelector(".fi-pagination") === null'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});
