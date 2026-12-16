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

it('opens the page of a repository when a row of the list is clicked anywhere, and shows its display loaded', function (string $scheme, int $width, int $cell): void {
    $page = openOnGitHub('/github/repositories', $width, $scheme);

    // The page was opened wide and then made narrow: the sidebar closes, and what dims the page behind it goes with it.
    untilOnGitHub($page, '(() => { const overlay = document.querySelector(".fi-sidebar-close-overlay"); return overlay === null || overlay.getClientRects().length === 0 })()', 'the sidebar of a narrow screen closed');

    // Each cell of the row is under a link to the page of its repository, from side to side and from top to bottom:
    // what is under the pointer in the middle and in the corners of each cell is that link.
    $under = $page->script('[...document.querySelectorAll(".fi-ta-table tbody tr:first-child td")].map((cell) => { cell.scrollIntoView({ block: "center", inline: "center" }); const box = cell.getBoundingClientRect(); return [[box.left + box.width / 2, box.top + box.height / 2], [box.left + 2, box.top + 2], [box.right - 2, box.bottom - 2]].map(([x, y]) => { const found = document.elementFromPoint(x, y); return found === null ? "nothing" : found.tagName + " " + found.getAttribute("href") }).join(", ") })');

    expect($under)->toBe(array_fill(0, 6, 'A /github/repositories/acme/loom, A /github/repositories/acme/loom, A /github/repositories/acme/loom'));

    // The row under the pointer says it answers: the pointer of a link.
    expect($page->script('getComputedStyle(document.querySelector(".fi-ta-table tbody tr:first-child .trama-ta-row-link")).cursor'))->toBe('pointer');

    $page->click(".fi-ta-table tbody tr:first-child td:nth-child({$cell})");

    untilOnGitHub($page, 'window.location.pathname === "/github/repositories/acme/loom" && document.querySelector(".fi-header-heading")?.innerText.trim() === "acme/loom"', 'the page of the repository opened');
    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("The loom of Acme.")', 'the display of the repository loaded');

    $page->assertSee('The loom of Acme.')
        ->assertSee('Description')
        ->assertSee('PHP')
        ->assertSee('Public')
        ->assertSee('Stars')
        ->assertSee('14')
        ->assertSee('Last push')
        ->assertNoJavaScriptErrors();

    // And it fits the screen it was opened on.
    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
})->with([
    'in light, a click on the name' => ['light', 1280, 1],
    'in dark, a click on the language' => ['dark', 1280, 4],
    'on a phone, a click on the name' => ['light', 390, 1],
    'on a phone in dark, a click on the owner' => ['dark', 390, 2],
]);

it('gives a row that opens a page one link for the keyboard and a screen reader, named by its first cell, and Enter on it opens the page', function (): void {
    $page = openOnGitHub('/github/repositories');

    $row = '.fi-ta-table tbody tr:first-child';

    // A real link, with its address written when the table was drawn, and nothing of a script on it: a new tab opens it as any link.
    expect($page->script('(() => { const links = [...document.querySelectorAll("'.$row.' a.trama-ta-row-link")]; return [links.length, links.filter((link) => link.tabIndex >= 0).length, links.filter((link) => link.getAttribute("aria-hidden") === "true").length, links.every((link) => link instanceof HTMLAnchorElement && link.getAttribute("href") === "/github/repositories/acme/loom" && link.target === "" && link.getAttributeNames().every((name) => ! name.startsWith("wire:") && ! name.startsWith("x-") && ! name.startsWith("@")))] })()'))
        ->toBe([6, 1, 5, true])
        // A screen reader reads the one link of the row with the name of what its first cell holds.
        ->and($page->script('(() => { const link = document.querySelector("'.$row.' a.trama-ta-row-link:not([aria-hidden])"); return document.getElementById(link.getAttribute("aria-labelledby")).innerText.trim() })()'))->toBe('acme/loom');

    // What a cell holds that can be pressed stands above the link of its row, and still answers the pointer.
    expect($page->script('(() => { const cell = document.querySelector("'.$row.' td:nth-child(3) .fi-ta-col"); const button = document.createElement("button"); button.type = "button"; button.textContent = "Press"; cell.append(button); const box = button.getBoundingClientRect(); const found = document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2) === button; button.remove(); return found })()'))->toBeTrue();

    // The keyboard reaches the link, which shows it, and Enter opens the page.
    $link = $row.' a.trama-ta-row-link:not([aria-hidden])';
    $page->script('document.querySelector("'.$link.'").focus({ focusVisible: true })');

    expect($page->script('document.activeElement === document.querySelector("'.$link.'")'))->toBeTrue();

    $page->keys($link, 'Enter');

    untilOnGitHub($page, 'window.location.pathname === "/github/repositories/acme/loom"', 'Enter on the link of the row opened the page');

    $page->assertSeeIn('.fi-header-heading', 'acme/loom')->assertNoJavaScriptErrors();
});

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

it('shows the dashboard on a wide screen: the account at the left as tall as the two at its right, three to two under them, and the commits and the pull requests side by side, nothing cut, each part loading as it comes into sight', function (string $scheme): void {
    $page = openOnGitHub('/github', 1280, $scheme);

    $page->assertSeeIn('.fi-header-heading', 'Dashboard')
        ->assertSeeIn('.fi-sidebar-nav', 'Dashboard');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Ana of Acme") && document.body.innerText.includes("Public repositories")', 'the account loaded');
    // The picture of the account has no file here, and the browser takes its time to say so: until then it is drawn waiting, with no initials.
    untilOnGitHub($page, 'document.querySelector(".trama-avatar .trama-loading") === null', 'the picture of the account stopped waiting for its file');

    // The rows of the page: the account and the stack at its right, two to three; the repositories and the
    // organisations, three to two; the commits and the pull requests, half and half.
    $columns = $page->script('[...document.querySelectorAll(".trama-grid-box > .trama-grid")].map((grid) => [...grid.children].map((item) => item.getBoundingClientRect().width))');
    $first = $page->script(<<<'JS'
        (() => {
            const row = document.querySelector('.trama-grid-box > .trama-grid')
            const [account, stack] = [...row.children].map((item) => item.firstElementChild)
            const avatar = account.querySelector('.trama-avatar')
            const picture = avatar.getBoundingClientRect()
            const name = [...account.querySelectorAll('.trama-display-piece')].find((piece) => piece.innerText === 'Ana of Acme').getBoundingClientRect()
            // The section of the card and, inside it, the section of the login and since when.
            const card = avatar.closest('.trama-grid')
            const inside = card.querySelector('section')
            const room = card.clientWidth - parseFloat(getComputedStyle(card).paddingLeft) - parseFloat(getComputedStyle(card).paddingRight)
            const middle = (element) => { const range = document.createRange(); range.selectNodeContents(element); const rect = range.getBoundingClientRect(); return (rect.left + rect.right) / 2 }
            const values = inside === null ? [] : [...inside.querySelectorAll('.trama-display-value')]

            return {
                stack: stack.classList.contains('trama-stack') && stack.children.length === 2,
                sameHeight: Math.abs(account.getBoundingClientRect().height - stack.getBoundingClientRect().height) < 1,
                pictureAtLeft: picture.right <= name.left,
                centeredTogether: Math.abs((picture.top + picture.bottom) / 2 - (name.top + name.bottom) / 2) < 2,
                // The avatar of the account, as wide as its column, as it says: a square, cut to a circle, never over the name beside it.
                pictureRound: Math.abs(picture.width - picture.height) < 0.5 && getComputedStyle(avatar).borderTopLeftRadius === '9999px',
                pictureAsWideAsItsColumn: picture.width > 40 && Math.abs(picture.width - parseFloat(getComputedStyle(avatar.closest('.trama-grid')).gridTemplateColumns)) < 0.5,
                // The name of the account is read once: the avatar is decoration.
                nameOnce: account.innerText.split('Ana of Acme').length === 2 && account.querySelector('img[alt="Ana of Acme"]') === null,
                // Its picture does not load here: the initials of the account, at the size of the avatar.
                initials: avatar.innerText === 'AO' && Math.abs(parseFloat(getComputedStyle(avatar.querySelector('.trama-avatar-initials')).fontSize) - picture.width * 0.4) < 0.5,
                noStack: account.querySelector('.trama-stack') === null,
                // No line: under the avatar and the name, a section inside the section, the whole row.
                noLine: account.querySelector('.trama-piece-separator') === null,
                sectionInsideTheWholeRow: account.querySelectorAll('section section').length === 1 && Math.abs(inside.getBoundingClientRect().width - room) < 1 && inside.getBoundingClientRect().top >= Math.max(picture.bottom, name.bottom),
                // The login and since when in its two columns, side by side, each in the center of its column: its
                // label over the middle of its text, and the two as far from the middle of the section.
                loginAndSinceInTwoColumns: getComputedStyle(inside.querySelector('.trama-grid')).gridTemplateColumns.split(' ').length === 2 && values.map((value) => value.querySelector('.trama-display-label').innerText).join() === 'Login,Since' && Math.round(values[0].getBoundingClientRect().top) === Math.round(values[1].getBoundingClientRect().top),
                loginAndSinceCentered: values.every((value) => Math.abs(middle(value.querySelector('.trama-display-label')) - middle(value.querySelector('.trama-display-text'))) < 1) && Math.abs((middle(values[0]) + middle(values[1])) / 2 - (inside.getBoundingClientRect().left + inside.getBoundingClientRect().right) / 2) < 2,
            }
        })()
    JS);

    expect($columns)->toHaveCount(3)
        // The account one column of three, the stack two.
        ->and(abs(2 * $columns[0][0] - $columns[0][1]))->toBeLessThan(26)
        // Three columns of five and two, the gaps between them.
        ->and(abs(2 * $columns[1][0] - 3 * $columns[1][1]))->toBeLessThan(26)
        ->and(abs($columns[2][0] - $columns[2][1]))->toBeLessThan(2)
        ->and($first)->toBe(['stack' => true, 'sameHeight' => true, 'pictureAtLeft' => true, 'centeredTogether' => true, 'pictureRound' => true, 'pictureAsWideAsItsColumn' => true, 'nameOnce' => true, 'initials' => true, 'noStack' => true, 'noLine' => true, 'sectionInsideTheWholeRow' => true, 'loginAndSinceInTwoColumns' => true, 'loginAndSinceCentered' => true])
        // The numbers of the account in the center of their room.
        ->and($page->script('[...[...document.querySelectorAll(".trama-display")].find((display) => display.innerText.includes("Public repositories")).querySelectorAll(".trama-display-value")].map((value) => { const room = value.getBoundingClientRect(); const range = document.createRange(); range.selectNodeContents(value.querySelector(".trama-display-text")); const text = range.getBoundingClientRect(); return [value.querySelector(".trama-display-label").innerText, Math.abs((text.left - room.left) - (room.right - text.right)) < 2] })'))->toBe([
            ['Public repositories', true],
            ['Followers', true],
            ['Following', true],
        ])
        // Every section of the page holds its table flush, and nothing of a table is cut: what is long breaks in lines.
        ->and($page->script('document.querySelectorAll(".trama-section-flush").length'))->toBe(4)
        ->and($page->script('[...document.querySelectorAll(".trama-grid-box > .trama-grid")[2].querySelectorAll(".fi-ta-content-ctn")].map((table) => table.scrollWidth <= table.clientWidth + 1)'))->toBe([true, true])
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
    untilOnGitHub($page, 'document.body.innerText.includes("Keep the notes of each loom") && document.body.innerText.includes("Ana of Acme")', 'every part loaded');

    $tops = $page->script(<<<'JS'
        (() => {
            const text = (wanted) => [...document.querySelectorAll('.trama-display-label, .fi-section-header-heading')].find((element) => element.innerText === wanted)
            return ['Login', 'Open pull requests', 'Public repositories', 'Repositories in sight', 'Organisations', 'Commits', 'Pull requests'].map((wanted) => Math.round(text(wanted).getBoundingClientRect().top + window.scrollY))
        })()
    JS);

    expect($tops)->toBe(array_values(array_unique($tops)))
        ->and($tops)->toBe((static function (array $tops): array {
            sort($tops);

            return $tops;
        })($tops))
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    // The card of the account, a section of three columns that says no horizontal alignment: the avatar as wide as its
    // column, and the name, which says Left and is narrower than its two columns, where they begin, at the right of it.
    $card = $page->script(<<<'JS'
        (() => {
            const card = document.querySelector('.trama-display .trama-grid')
            const style = getComputedStyle(card)
            const column = parseFloat(style.gridTemplateColumns)
            // The room of the items: the body of the section keeps a padding around them.
            const left = card.getBoundingClientRect().left + parseFloat(style.paddingLeft)
            const right = card.getBoundingClientRect().right - parseFloat(style.paddingRight)
            const second = left + column + parseFloat(style.columnGap)
            const picture = card.querySelector('.trama-avatar').getBoundingClientRect()
            const range = document.createRange()
            range.selectNodeContents(card.children[1])
            const name = range.getBoundingClientRect()

            return {
                pictureAsWideAsItsColumn: Math.abs(picture.left - left) < 0.5 && Math.abs(picture.width - column) < 0.5 && Math.abs(picture.height - column) < 0.5,
                nameNarrowerThanItsColumns: name.width < right - second - 10,
                nameWhereItsColumnsBegin: Math.abs(name.left - second) < 1.5,
            }
        })()
    JS);

    expect($card)->toBe(['pictureAsWideAsItsColumn' => true, 'nameNarrowerThanItsColumns' => true, 'nameWhereItsColumnsBegin' => true]);

    $page->script('window.scrollTo(0, 0)');
    keepPicture($page, "dashboard-390-{$scheme}");

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);

it('reads the account once for its two displays: they load together, and GET /user is in one update alone', function (): void {
    // The debug panel draws only in debug mode, and the server of these tests answers outside it.
    app(Kernel::class)->pushMiddleware(ServesInDebugMode::class);

    $page = openOnGitHub('/github');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Ana of Acme") && document.body.innerText.includes("Public repositories") && document.body.innerText.includes("Keep the notes of each loom")', 'every part loaded');
    // The three displays and the four tables, each loaded in an update of its own.
    untilOnGitHub($page, 'window.Alpine.$data(document.querySelector(".trama-debug")).updates >= 7', 'the debug panel counted the seven updates');

    $entries = $page->script('[...document.querySelectorAll("#trama-debug-entries details.trama-debug-entry")].map((entry) => [entry.querySelector("summary").innerText.trim().replace(/\\s+/g, " "), entry.textContent])');
    // The two displays of the account: the first and the third of the page.
    $ofTheAccount = array_values(array_filter($entries, static fn (array $entry): bool => preg_match('/^Update of DashboardPage::display\((0|2)\): load\(\)/', $entry[0]) === 1));
    // The log of each entry has a line for each call: the account is asked in one entry alone, of one of them.
    $askedTheAccount = array_values(array_filter($entries, static fn (array $entry): bool => str_contains($entry[1], 'method=GET path=/user status=')));

    expect($ofTheAccount)->toHaveCount(2)
        ->and($askedTheAccount)->toHaveCount(1)
        ->and(in_array($askedTheAccount[0], $ofTheAccount, true))->toBeTrue();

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

it('keeps between the two blocks of the stack of the dashboard the gap the page has between its blocks, and the three numbers of the account in one row from a small screen', function (int $width, bool $inOneRow, int $about): void {
    $page = openOnGitHub('/github', $width, 'dark');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Public repositories") && document.body.innerText.includes("Open pull requests")', 'the stack loaded');

    $measured = $page->script(<<<'JS'
        (() => {
            const rows = [...document.querySelectorAll('.trama-grid-box')].filter((box) => box.closest('.trama-display') === null)
            const [first, second] = [...[...document.querySelectorAll('.trama-stack')].find((stack) => stack.closest('.trama-display') === null).children].map((block) => block.getBoundingClientRect())
            const numbers = [...document.querySelectorAll('.trama-grid')].find((grid) => grid.innerText.includes('Public repositories') && grid.closest('.trama-display') !== null)

            return {
                stackGap: Math.round(second.top - first.bottom),
                pageGap: Math.round(rows[1].getBoundingClientRect().top - rows[0].getBoundingClientRect().bottom),
                numbersInOneRow: new Set([...numbers.children].map((value) => Math.round(value.getBoundingClientRect().top))).size === 1,
                numbersWidth: Math.round(numbers.getBoundingClientRect().width),
            }
        })()
    JS);

    expect([$measured['stackGap'], $measured['pageGap'], $measured['numbersInOneRow']])->toBe([32, 32, $inOneRow])
        ->and($measured['numbersWidth'])->toBeGreaterThan($about - 100)->toBeLessThan($about + 100);
})->with([
    // Three values in one row from Screen::Small: on a laptop of 1110px and on a screen of 1280px and wider.
    'a laptop of 1110px' => [1110, true, 430],
    'a window of 1280px' => [1280, true, 520],
    'a window of 2200px' => [2200, true, 720],
    // A phone: under Screen::Small, the values stack.
    'a phone' => [390, false, 310],
]);

it('draws the name of the account large on a phone and extra large from a large screen, its login and since when side by side in their section', function (int $width, string $fontSize): void {
    $page = openOnGitHub('/github', $width, 'light');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Ana of Acme")', 'the account loaded');

    $measured = $page->script(<<<'JS'
        (() => {
            const name = [...document.querySelectorAll('.trama-display-piece')].find((piece) => piece.innerText === 'Ana of Acme').firstElementChild
            const [login, since] = ['Login', 'Since'].map((label) => [...document.querySelectorAll('.trama-display-label')].find((element) => element.innerText === label).getBoundingClientRect())

            // The section inside the section of the card: two columns on every screen.
            const inside = name.closest('section').querySelector('section')

            return { fontSize: getComputedStyle(name).fontSize, sideBySide: Math.round(login.top) === Math.round(since.top) && login.left < since.left, inTheirSection: [...inside.querySelectorAll('.trama-display-label')].map((label) => label.innerText) }
        })()
    JS);

    expect($measured)->toBe(['fontSize' => $fontSize, 'sideBySide' => true, 'inTheirSection' => ['Login', 'Since']]);
})->with([
    // Size::Large on a phone: the text-2xl of the panel.
    'a phone' => [390, '24px'],
    // Size::ExtraLarge from Screen::Large: the text-4xl of the panel.
    'a window of 1280px' => [1280, '36px'],
]);

it('stacks the grids of the dashboard on a phone, in the written order', function (): void {
    $page = openOnGitHub('/github', 390, 'light');

    untilEveryPartLoaded($page);
    untilOnGitHub($page, 'document.body.innerText.includes("Public repositories")', 'the account loaded');

    expect($page->script('[...document.querySelectorAll(".trama-grid-box > .trama-grid")].map((grid) => getComputedStyle(grid).gridTemplateColumns.split(" ").length)'))->toBe([1, 1, 1]);
});
