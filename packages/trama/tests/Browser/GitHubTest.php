<?php

declare(strict_types=1);

use App\Panels\GitHubPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\GitHubRecordings;
use Trama\Tests\Fixtures\ServesInDebugMode;

/*
 * The panel of the demo over GitHub in a real browser. GitHub is never
 * asked: its API is stood in for by the answers recorded by hand, and the
 * session of the panel is put in place by the test, since no test can sign
 * in on GitHub.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(GitHubPanel::routes());

    // The session a login on GitHub would have left, for the browser of the test.
    Route::middleware('web')->get('/signed-in-on-github-for-the-test', function (Request $request, PanelSessions $sessions): string {
        $sessions->put($request, 'github', new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo', 'read:org']));

        return 'Signed in.';
    });

    (new GitHubRecordings)->answer();

    $_ENV['GITHUB_CLIENT_ID'] = 'the-id-of-the-oauth-app';
    $_ENV['GITHUB_CLIENT_SECRET'] = 'the-secret-of-the-oauth-app';
});

afterEach(function (): void {
    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);
});

/** Opens a page of the panel over GitHub as somebody signed in, and waits for its table to be ready. */
function openOnGitHub(string $address, int $width = 1280, string $scheme = 'light'): mixed
{
    visit('/signed-in-on-github-for-the-test')->assertSee('Signed in.');

    $page = visit($address, ['colorScheme' => $scheme])->resize($width, 900)->assertPathIs((string) parse_url($address, PHP_URL_PATH));

    foreach (range(1, 100) as $try) {
        // The dashboard has no filter until its commits load: its tables are enough there.
        $filters = parse_url($address, PHP_URL_PATH) === '/github' ? 'true' : 'document.querySelector(".trama-ta-filters .fi-select-input-btn") !== null';

        if ($page->script('window.Livewire !== undefined && window.Livewire.all().some((component) => component.name === "trama-table-block") && '.$filters) === true) {
            return $page;
        }

        usleep(50_000);
    }

    throw new LogicException('The table of the page never became ready.');
}

/** The first cell of each row of the table. */
function firstCells(mixed $page): array
{
    return (array) $page->script('[...document.querySelectorAll(".fi-ta-table tbody tr td:first-child")].map((cell) => cell.innerText.trim())');
}

/** Waits until the first row of the table is this one. */
function untilTheFirstRowIs(mixed $page, string $text): void
{
    foreach (range(1, 120) as $try) {
        if ((firstCells($page)[0] ?? '') === $text) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The first row never was [{$text}]. It is [".(firstCells($page)[0] ?? '').'].');
}

it('lists the repositories of the person, goes to the next page GitHub said and back, and filters by visibility', function (): void {
    $page = openOnGitHub('/github/repositories');

    $page->assertSeeIn('.fi-header-heading', 'Repositories')
        ->assertSeeIn('.fi-sidebar-nav', 'Repositories')
        ->assertSeeIn('.fi-sidebar-nav', 'Issues')
        ->assertSeeIn('.fi-ta-table thead', 'Last push')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Write');

    expect(firstCells($page))->toBe(['acme/loom', 'acme-ana/notes'])
        // Previous and next, and no numbers: GitHub counts nothing.
        ->and($page->script('[document.querySelector(".fi-pagination-items") === null, document.querySelector(".fi-pagination-overview") === null]'))->toBe([true, true]);

    // The next page: the cursor in the address is the number GitHub gave.
    $page->click('.fi-pagination-next-btn');
    untilTheFirstRowIs($page, 'acme/shuttle');

    expect(firstCells($page))->toBe(['acme/shuttle', 'acme/warp'])
        ->and((string) parse_url($page->url(), PHP_URL_QUERY))->toBe('cursor=2');

    $page->click('.fi-pagination-next-btn');
    untilTheFirstRowIs($page, 'acme/weft');

    // The last page has no next.
    expect($page->script('document.querySelector(".fi-pagination-next-btn") === null'))->toBeTrue();

    $page->back();
    untilTheFirstRowIs($page, 'acme/shuttle');

    // Only the private ones: one page, so no pagination at all.
    $page->click('#filter-visibility');
    $page->click('.trama-ta-filters [role="option"]:has-text("Private")');
    $page->click('.trama-ta-filters-apply');
    untilTheFirstRowIs($page, 'acme-ana/notes');

    // One page: no previous and no next, and the size of a page still to choose.
    expect(firstCells($page))->toBe(['acme-ana/notes', 'acme/warp'])
        ->and($page->script('[document.querySelector(".fi-pagination-previous-btn, .fi-pagination-next-btn") === null, document.querySelector("#size") !== null]'))->toBe([true, true])
        ->and($page->script('new URLSearchParams(window.location.search).get("filter[visibility]")'))->toBe('private');

    $page->assertNoJavaScriptErrors();
});

it('lists the issues with "Open" selected, says which is a pull request, and shows no results for a filter that matches none', function (): void {
    $page = openOnGitHub('/github/issues');

    $page->assertSeeIn('.fi-header-heading', 'Issues')
        ->assertSeeIn('.trama-ta-filters-clear', 'Clear');

    expect($page->script('document.querySelector("#filter-state").innerText.trim()'))->toBe('Open')
        ->and(firstCells($page))->toBe(['The shuttle jams on a long thread', 'Free the shuttle before each pass', 'Document the warp tension'])
        ->and($page->script('[...document.querySelectorAll(".fi-ta-table tbody tr td:nth-child(3)")].map((cell) => cell.innerText.trim())'))->toBe(['Issue', 'Pull request', 'Issue']);

    $page->click('#filter-filter');
    $page->click('.trama-ta-filters [role="option"]:has-text("Mentioning me")');
    $page->click('.trama-ta-filters-apply');

    foreach (range(1, 120) as $try) {
        if ($page->script('document.querySelector(".fi-ta-empty-state-heading")?.innerText ?? ""') === 'No results') {
            break;
        }

        usleep(50_000);
    }

    $page->assertSeeIn('.fi-ta-empty-state', 'No results')->assertNoJavaScriptErrors();
});

it('says on the login page what to set when the application has no OAuth App, and offers GitHub when it has one', function (): void {
    $page = visit('/github/login');

    $page->assertSee('Sign in')->assertPresent('a.trama-login-submit[href*="/github/login/redirect"]')->assertNoJavaScriptErrors();

    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);

    $page = visit('/github/login');

    $page->assertSee('This panel is not set up yet')
        ->assertSee('GITHUB_CLIENT_ID')
        ->assertSee('/github/login/callback')
        ->assertMissing('a.trama-login-submit')
        ->assertNoJavaScriptErrors();

    // And it fits a narrow screen, its long address included.
    $page->resize(390, 844);

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
});

it('fits a narrow screen: the two lists, with their filters stacked', function (string $address): void {
    $page = openOnGitHub($address, 390);

    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($page->script('document.querySelector(".trama-ta-filters").getBoundingClientRect().right <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['/github/repositories', '/github/issues']);

/** Keeps a picture of the page for whoever reviews the step, when the folder for them is there. Nothing otherwise. */
function keepPicture(mixed $page, string $name): void
{
    if (is_dir(__DIR__.'/Screenshots/9c')) {
        $page->page()->waitForLoadState('networkidle');
        $page->page()->screenshot(fullPage: true, filename: '9c/'.$name);
    }
}

/** Brings each skeleton into sight, one after the other, until every block that loads apart has loaded. */
function untilEveryPartLoaded(mixed $page): void
{
    untilOnGitHub($page, '(() => { const skeleton = document.querySelector(".trama-skeleton"); if (skeleton !== null) { skeleton.scrollIntoView(); return false } return true })()', 'every part that loads apart loaded');
}

/** Waits until the page says this is true. */
function untilOnGitHub(mixed $page, string $condition, string $what): void
{
    foreach (range(1, 120) as $try) {
        if ($page->script($condition) === true) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The page never got to this: {$what}.");
}

// The dashboard

it('shows the dashboard on a wide screen: the account and its numbers in two cards side by side, three to two under them, and the commits and the pull requests side by side, nothing cut, each part loading as it comes into sight', function (string $scheme): void {
    $page = openOnGitHub('/github', 1280, $scheme);

    $page->assertSeeIn('.fi-header-heading', 'Dashboard')
        ->assertSeeIn('.fi-sidebar-nav', 'Dashboard');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Ana of Acme")', 'the account loaded');

    // The columns of the page: the repositories and the organisations, three to two; the commits and the pull
    // requests, half and half. Inside the display of the account, its two cards, two to three.
    $columns = $page->script('[...document.querySelectorAll(".trama-columns")].filter((columns) => columns.closest(".trama-display") === null).map((columns) => [...columns.children].map((column) => column.getBoundingClientRect().width))');
    $cards = $page->script('[...document.querySelector(".trama-display > .trama-display-content > .trama-columns").children].map((card) => { const box = card.getBoundingClientRect(); return [box.width, box.top, card.querySelector(".fi-section-header-heading").innerText, box.height]; })');

    expect($columns)->toHaveCount(2)
        ->and(abs(2 * $columns[0][0] - 3 * $columns[0][1]))->toBeLessThan(3)
        ->and(abs($columns[1][0] - $columns[1][1]))->toBeLessThan(2)
        // The two cards side by side, at the same height and of the same height, two to three; the display draws no
        // frame around them.
        ->and(array_column($cards, 2))->toBe(['Account', 'Numbers'])
        ->and(abs($cards[0][1] - $cards[1][1]))->toBeLessThan(1)
        ->and(abs($cards[0][3] - $cards[1][3]))->toBeLessThan(1)
        ->and(abs(3 * $cards[0][0] - 2 * $cards[1][0]))->toBeLessThan(3)
        ->and($page->script('getComputedStyle(document.querySelector(".trama-display")).boxShadow'))->toBe('none')
        // The name of the account breaks in two lines, the second to the right of the avatar as the first, and the
        // avatar beside the first line.
        ->and($page->script('(() => { const name = [...document.querySelectorAll(".trama-display-text")].find((value) => value.innerText.includes("Ana of Acme")); const avatar = name.querySelector(".trama-avatar").getBoundingClientRect(); const range = document.createRange(); range.selectNodeContents(name.querySelector(".trama-with-avatar-text")); const lines = [...range.getClientRects()]; return [new Set(lines.map((line) => Math.round(line.top))).size, lines.every((line) => line.left >= avatar.right), Math.abs(avatar.top - name.getBoundingClientRect().top) < 2] })()'))->toBe([2, true, true])
        // Every value in the center of its room but the name, at the left of its own.
        ->and($page->script('[...document.querySelectorAll(".trama-display-value")].map((value) => { const room = value.getBoundingClientRect(); const range = document.createRange(); range.selectNodeContents(value.querySelector(".trama-display-text")); const text = range.getBoundingClientRect(); return [value.querySelector(".trama-display-label").innerText, Math.abs((text.left - room.left) - (room.right - text.right)) < 2, Math.abs(text.left - room.left) < 1] })'))->toBe([
            // The name fills its room as it breaks: it starts at the left, which is what is asked of it.
            ['Signed in as', true, true],
            ['Login', true, false],
            ['Since', true, false],
            ['Public repositories', true, false],
            ['Followers', true, false],
            ['Following', true, false],
        ])
        // Every section of the page holds its table flush, and nothing of a table is cut: what is long breaks in lines.
        ->and($page->script('document.querySelectorAll(".trama-section-flush").length'))->toBe(4)
        ->and($page->script('[...document.querySelectorAll(".trama-columns")].filter((columns) => columns.closest(".trama-display") === null)[1].querySelectorAll(".fi-ta-content-ctn").length'))->toBe(2)
        ->and($page->script('[...[...document.querySelectorAll(".trama-columns")].filter((columns) => columns.closest(".trama-display") === null)[1].querySelectorAll(".fi-ta-content-ctn")].map((table) => table.scrollWidth <= table.clientWidth + 1)'))->toBe([true, true])
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Tighten the warp before weaving") && document.body.innerText.includes("Keep the notes of each loom")', 'the commits and the pull requests loaded');

    $page->script('window.scrollTo(0, 0)');
    keepPicture($page, "dashboard-1280-{$scheme}");

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);

it('stacks the dashboard on a phone, in the written order, with nothing wider than the screen', function (string $scheme): void {
    $page = openOnGitHub('/github', 390, $scheme);

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Keep the notes of each loom")', 'the pull requests loaded');

    $tops = $page->script('["Account", "Numbers", "Repositories in sight", "Organisations", "Commits", "Pull requests"].map((title) => Math.round([...document.querySelectorAll(".fi-section-header-heading")].find((heading) => heading.innerText === title).getBoundingClientRect().top + window.scrollY))');

    expect($tops)->toBe(array_values(array_unique($tops)))
        ->and($tops)->toBe((static function (array $tops): array {
            sort($tops);

            return $tops;
        })($tops))
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->script('window.scrollTo(0, 0)');
    keepPicture($page, "dashboard-390-{$scheme}");

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);

it('reads the account once for its two cards: the debug panel has one update of the display, with its one call to GET /user', function (): void {
    // The debug panel draws only in debug mode, and the server of these tests answers outside it.
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = openOnGitHub('/github');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Ana of Acme") && document.body.innerText.includes("Keep the notes of each loom")', 'every part loaded');
    // The display and the four tables, each loaded in an update of its own.
    untilOnGitHub($page, 'window.Alpine.$data(document.querySelector(".trama-debug")).updates >= 5', 'the debug panel counted the five updates');

    $entries = $page->script('[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry")].map((entry) => [entry.querySelector("summary").innerText.trim().replace(/\\s+/g, " "), entry.textContent])');
    $ofTheDisplay = array_values(array_filter($entries, static fn (array $entry): bool => str_starts_with($entry[0], 'Update of DashboardPage::display(0): load()')));
    // The log of each entry has a line for each call: the account is asked in one entry alone.
    $askedTheAccount = array_values(array_filter($entries, static fn (array $entry): bool => str_contains($entry[1], 'method=GET path=/user status=')));

    expect($ofTheDisplay)->toHaveCount(1)
        ->and($ofTheDisplay[0][0])->toMatch('/^Update of DashboardPage::display\(0\): load\(\) [0-9.,]+ ms, 1 API call$/')
        ->and($askedTheAccount)->toBe($ofTheDisplay);

    $page->assertNoJavaScriptErrors();
});

it('asks the commits of a repository as soon as it is chosen, by the search of GitHub', function (): void {
    $page = openOnGitHub('/github');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Tighten the warp before weaving") && document.querySelector("#commit_filter-repository") !== null && window.Alpine.$data(document.querySelector("[data-trama-table-address=commit_] .trama-ta-filters")).values !== undefined', 'the commits loaded');

    $page->click('#commit_filter-repository');
    $page->click('[data-trama-table-address="commit_"] .trama-ta-filters [role="option"]:has-text("acme-ana/notes")');

    // The search with "repo:acme-ana/notes" finds only the commit of that repository.
    untilOnGitHub($page, 'document.body.innerText.includes("Write down the sizes of the looms") && ! document.body.innerText.includes("Tighten the warp before weaving")', 'the commits of the repository chosen');

    $page->assertNoJavaScriptErrors();
});

it('changes the size of a page of the repositories: from the first page, in the address, one step of the history', function (): void {
    $page = openOnGitHub('/github/repositories?cursor=2');

    untilTheFirstRowIs($page, 'acme/shuttle');
    $page->select('#size', '50');

    untilOnGitHub($page, 'new URLSearchParams(window.location.search).get("size") === "50"', 'the size in the address');
    untilTheFirstRowIs($page, 'acme/loom');

    expect($page->script('document.querySelector("#size").value'))->toBe('50')
        ->and($page->script('new URLSearchParams(window.location.search).get("cursor")'))->toBeNull();

    keepPicture($page, 'repositories-size-50');

    $page->back();
    untilTheFirstRowIs($page, 'acme/shuttle');

    // Back to the size the table gives.
    expect($page->script('document.querySelector("#size").value'))->toBe('10');

    $page->assertNoJavaScriptErrors();
});

it('shows the lists with their new filters and the avatars of the owners', function (string $address, string $name): void {
    $page = openOnGitHub($address);

    keepPicture($page, $name);

    $page->assertNoJavaScriptErrors();
})->with([
    ['/github/repositories?filter[owner]=acme', 'repositories-owner-acme'],
    ['/github/issues?filter[repository]=acme/loom', 'issues-repository-loom'],
]);

it('lays the filters of the issues out in one row at 1280: each field the width it needs, "Apply" and "Clear" right after the last one, at its foot', function (): void {
    $page = openOnGitHub('/github/issues?filter[repository]=acme/loom');

    $row = $page->script(<<<'JS'
        (() => {
            const fields = [...document.querySelectorAll('.trama-ta-filters-fields > .fi-fo-field')]
            const controls = fields.map((field) => field.querySelector('.fi-input-wrp').getBoundingClientRect())
            const bar = document.querySelector('.trama-ta-filters .fi-ta-filters').getBoundingClientRect()
            const buttons = document.querySelector('.trama-ta-filters-buttons')
            const placed = buttons.getBoundingClientRect()
            const last = fields[fields.length - 1].getBoundingClientRect()

            return {
                fields: fields.length,
                lines: new Set(fields.map((field) => Math.round(field.getBoundingClientRect().top))).size,
                heights: new Set(controls.map((control) => Math.round(control.height))).size,
                // No field stretched to the row: each one well under its width.
                noneStretched: fields.every((field) => field.getBoundingClientRect().width <= bar.width / 2),
                buttonsAfterTheLast: Math.round(placed.left - last.right) === 24 && Math.round(placed.bottom) === Math.round(controls[controls.length - 1].bottom),
                order: [...buttons.querySelectorAll('button')].map((button) => button.innerText.trim()),
                noLineUnder: document.querySelector('.trama-select-note') === null,
            }
        })()
    JS);

    expect($row)->toBe(['fields' => 3, 'lines' => 1, 'heights' => 1, 'noneStretched' => true, 'buttonsAfterTheLast' => true, 'order' => ['Apply', 'Clear'], 'noLineUnder' => true]);

    keepPicture($page, 'issues-filters');

    $page->assertNoJavaScriptErrors();
});

it('keeps the gap of the panel between two filters', function (): void {
    $page = openOnGitHub('/github/repositories');

    $gaps = $page->script(<<<'JS'
        (() => {
            const [first, second] = [...document.querySelectorAll('.trama-ta-filters-fields > .fi-fo-field')].map((field) => field.getBoundingClientRect())

            return {
                between: Math.round(second.left - first.right),
                bar: parseFloat(getComputedStyle(document.querySelector('.trama-ta-filters .fi-ta-filters')).columnGap),
            }
        })()
    JS);

    expect($gaps)->toEqual(['between' => 24, 'bar' => 24]);

    keepPicture($page, 'repositories-owner-acme');
});

it('puts "Clear" right after the last filter of the commits and of the pull requests, and under them on a phone', function (int $width, array $expected): void {
    $page = openOnGitHub('/github');
    $page->resize($width, 900);

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.querySelectorAll("[data-trama-table-address] .trama-ta-filters-clear").length >= 1 && document.querySelector("[data-trama-table-address=pull_request_] .trama-choice-buttons") !== null', 'the filters of the commits and of the pull requests');

    // The commits get a repository chosen, so "Clear" shows.
    $page->click('#commit_filter-repository');
    $page->click('[data-trama-table-address="commit_"] .trama-ta-filters [role="option"]:has-text("acme-ana/notes")');
    untilOnGitHub($page, 'document.querySelector("[data-trama-table-address=commit_] .trama-ta-filters-clear") !== null', 'the commits filtered');

    $placed = $page->script(<<<'JS'
        (() => {
            const of = (address) => {
                const bar = document.querySelector(`[data-trama-table-address=${address}] .trama-ta-filters`)
                const fields = [...bar.querySelectorAll('.trama-ta-filters-fields > *')].map((field) => field.getBoundingClientRect())
                const clear = bar.querySelector('.trama-ta-filters-clear').getBoundingClientRect()
                const last = fields[fields.length - 1]

                return {
                    clearBesideTheLast: Math.round(clear.bottom) === Math.round(last.bottom) && clear.left > last.right,
                    fieldsOnOneRow: new Set(fields.map((field) => Math.round(field.top))).size === 1,
                    nothingWider: bar.scrollWidth <= bar.clientWidth + 1,
                }
            }

            return { commits: of('commit_'), pulls: of('pull_request_') }
        })()
    JS);

    expect($placed)->toBe($expected);

    $page->assertNoJavaScriptErrors();
})->with([
    // Half the dashboard each: the select of the commits and its "Clear" fit, and so do the buttons of the state of
    // the pull requests, their only filter, and theirs.
    'wide' => [1280, ['commits' => ['clearBesideTheLast' => true, 'fieldsOnOneRow' => true, 'nothingWider' => true], 'pulls' => ['clearBesideTheLast' => true, 'fieldsOnOneRow' => true, 'nothingWider' => true]]],
    // A phone: every field takes the row, "Clear" under them.
    'phone' => [390, ['commits' => ['clearBesideTheLast' => false, 'fieldsOnOneRow' => true, 'nothingWider' => true], 'pulls' => ['clearBesideTheLast' => false, 'fieldsOnOneRow' => true, 'nothingWider' => true]]],
]);

it('gives the message of a commit the room the other columns leave, which keep their content on one line', function (): void {
    $page = openOnGitHub('/github');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Tighten the warp before weaving")', 'the commits loaded');

    $layout = $page->script(<<<'JS'
        (() => {
            // The cell of the message: its text, a new line, and the badge of its repository.
            const cell = [...document.querySelectorAll('.trama-raw.trama-wrap')].find((raw) => raw.firstChild?.textContent === 'Tighten the warp before weaving')
            const table = cell.closest('table')
            const range = document.createRange()
            range.selectNodeContents(cell.firstChild)
            const message = [...range.getClientRects()]
            const badge = cell.querySelector('.trama-badge').getBoundingClientRect()
            const others = [...table.querySelectorAll('tbody .fi-ta-text:not(.trama-wrap)')]

            return {
                lines: new Set(message.map((rect) => Math.round(rect.top))).size,
                badgeUnder: badge.top >= Math.max(...message.map((rect) => rect.bottom)) - 1 && cell.querySelector('.trama-badge').textContent === 'acme/loom',
                // The words of each other cell, not its avatar, on one line.
                othersOnOneLine: others.every((text) => { const words = [...text.childNodes].filter((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '').pop(); if (words === undefined) { return true } const line = document.createRange(); line.selectNodeContents(words); return new Set([...line.getClientRects()].map((rect) => Math.round(rect.top))).size === 1 }),
                fillsTheTable: Math.round(table.getBoundingClientRect().width) === Math.round(table.parentElement.clientWidth),
            }
        })()
    JS);

    // With the recorded commits, When takes a small part of the table: the message keeps what is left, and its
    // repository stands as a badge on the line under it.
    expect($layout)->toBe(['lines' => 1, 'badgeUnder' => true, 'othersOnOneLine' => true, 'fillsTheTable' => true]);
});
