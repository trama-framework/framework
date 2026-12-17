<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use App\Panels\GitHubPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as ApiRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\GitHubRecordings;
use Trama\Tests\Fixtures\OneSessionPerBrowser;

/*
 * What a person sees between the click on a row and the record: an API that
 * answers slowly on purpose, and the page that opens. The page draws its
 * title and the skeleton of each block at once, and calls no API; the
 * record arrives later, and nothing moves when it does. Every moment is
 * taken in the browser, with the clock of the machine, from a script that
 * runs before each document of the tab.
 */

/** How long the record waits, in milliseconds. */
const SLOW_RECORD = 1500;

/**
 * Runs before each document of the tab: it notes the click on a link of a
 * row, which the page that opens reads, the first moment the title, a
 * skeleton and the record are on the screen, where the block stands then,
 * and every move of the layout.
 */
const WATCHES_THE_PAGE = <<<'JS'
(() => {
    const watched = (window.tramaWatched = { at: {}, shift: 0, shifts: [] })
    // The moment is the one it entered the document; where it stands is taken once it is drawn, a frame later.
    const once = (name, extra) => {
        if (!(name in watched.at)) {
            watched.at[name] = Date.now()
            if (extra) requestAnimationFrame(() => { watched[name] = extra() })
        }
    }
    const box = (selector) => {
        const element = document.querySelector(selector)
        if (!element) return null
        const { top, left, width, height } = element.getBoundingClientRect()
        return { top: Math.round(top), left: Math.round(left), width: Math.round(width), height: Math.round(height) }
    }

    addEventListener('click', (event) => {
        if (event.target.closest('a.trama-ta-row-link')) {
            sessionStorage.setItem('trama-clicked', String(Date.now()))
            // A page opened over the list keeps the title of the list under it: the one that counts is the new one.
            document.querySelectorAll('.fi-header-heading').forEach((heading) => heading.setAttribute('data-trama-was-there', ''))
            delete watched.at.title
        }
    }, true)

    try {
        new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                if (!entry.hadRecentInput) {
                    watched.shift += entry.value
                    watched.shifts.push(entry.sources?.map((source) => source.node?.className ?? '') ?? [])
                }
            }
        }).observe({ type: 'layout-shift', buffered: true })
    } catch {}

    const look = () => {
        // The title of a page that opened, or of a page opened over the list.
        if (document.querySelector('#trama-over-heading, .fi-header-heading:not([data-trama-was-there])')) once('title', () => box('#trama-over-heading') ?? box('.fi-header-heading'))
        if (document.querySelector('.trama-display.trama-skeleton')) once('skeleton', () => box('.trama-display'))
        if (document.querySelector('.trama-display:not(.trama-skeleton)')) once('record', () => box('.trama-display'))
    }

    new MutationObserver(look).observe(document, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] })
    document.addEventListener('DOMContentLoaded', look)
})()
JS;

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    // Each browser has the session its cookie names: nothing of another test is signed in here.
    app(Kernel::class)->prependMiddleware(OneSessionPerBrowser::class);
});

afterEach(function (): void {
    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);
    Http::swap(new Factory);
    DemoApi::reset();
});

/**
 * The methods of components the request that is answered now asks for: what
 * tells the request that opened a page over the list from the one of a block
 * that loads.
 *
 * @return list<string>
 */
function methodsAsked(): array
{
    $methods = [];

    foreach ((array) request()->input('components', []) as $component) {
        foreach ((array) ($component['calls'] ?? []) as $call) {
            $methods[] = (string) ($call['method'] ?? '');
        }
    }

    return $methods;
}

/** The moments the page noted, and the click the page before it noted. */
function seenWhileItWaited(mixed $page): array
{
    return (array) $page->script('({ ...window.tramaWatched, clicked: Number(sessionStorage.getItem("trama-clicked")) })');
}

/** Waits until a script of the page answers true. */
function untilTheWaitShows(mixed $page, string $script, string $what): void
{
    foreach (range(1, 400) as $try) {
        if ($page->script($script) === true) {
            return;
        }

        usleep(10_000);
    }

    throw new LogicException("The page never showed {$what}. It is at [".$page->url().'] and says: '.mb_substr((string) $page->script('document.body.innerText'), 0, 400));
}

/**
 * What every test proves of the page that opened: in this order, the title
 * and the skeleton before the API answered, then the record, and nothing
 * moved meanwhile. It answers the numbers measured.
 *
 * @param  list<array{path: string, by: string, methods: list<string>, at: float}>  $calls
 * @return array<string, int|float>
 */
function itShowedItsStructureFirst(mixed $page, array &$calls, string $recordPath, string $pagePath): array
{
    untilTheWaitShows($page, 'window.tramaWatched?.at.record !== undefined', 'the record');
    usleep(200_000);

    $seen = seenWhileItWaited($page);
    $record = array_values(array_filter($calls, static fn (array $call): bool => $call['path'] === $recordPath));

    // The page itself called no API: the one call was asked by a block, as it loaded, and not by what opened the page.
    expect(array_filter($calls, static fn (array $call): bool => $call['by'] === $pagePath || in_array('open', $call['methods'], true)))->toBe([])
        ->and($record)->toHaveCount(1)
        ->and('/'.$record[0]['by'])->toBe((string) parse_url(app('livewire')->getUpdateUri(), PHP_URL_PATH));

    $answered = $record[0]['at'];

    expect($seen['clicked'])->toBeGreaterThan(0)
        // The title and the skeleton, before the API answered.
        ->and($seen['at']['title'])->toBeLessThan($answered)
        ->and($seen['at']['skeleton'])->toBeLessThan($answered)
        // The record after it.
        ->and($seen['at']['record'])->toBeGreaterThanOrEqual((int) $answered)
        // Nothing moved: the block stands where its skeleton stood, and the layout did not shift.
        ->and([$seen['record']['top'], $seen['record']['left'], $seen['record']['width']])->toBe([$seen['skeleton']['top'], $seen['skeleton']['left'], $seen['skeleton']['width']])
        ->and($seen['shift'])->toBeLessThan(0.01);

    return [
        'click to title (ms)' => $seen['at']['title'] - $seen['clicked'],
        'click to skeleton (ms)' => $seen['at']['skeleton'] - $seen['clicked'],
        'click to the answer of the API (ms)' => (int) round($answered - $seen['clicked']),
        'click to record on the screen (ms)' => $seen['at']['record'] - $seen['clicked'],
        'height of the skeleton (px)' => $seen['skeleton']['height'],
        'height with the record (px)' => $seen['record']['height'],
        'layout shift' => $seen['shift'],
    ];
}

it('shows the title and the skeleton of a repository before GitHub answers, calls nothing for the page, and the record arrives without moving anything', function (): void {
    Route::middleware('web')->group(GitHubPanel::routes());
    Route::middleware('web')->get('/signed-in-on-github-for-the-test', function (Request $request, PanelSessions $sessions): string {
        $sessions->put($request, 'github', new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo', 'read:org']));

        return 'Signed in.';
    });
    app('router')->getRoutes()->refreshNameLookups();
    $_ENV['GITHUB_CLIENT_ID'] = 'the-id-of-the-oauth-app';
    $_ENV['GITHUB_CLIENT_SECRET'] = 'the-secret-of-the-oauth-app';

    $calls = [];
    (new GitHubRecordings)->answer(slow: ['/repos/acme/loom' => SLOW_RECORD], answered: function (string $path, float $at) use (&$calls): void {
        $calls[] = ['path' => $path, 'by' => request()->path(), 'methods' => methodsAsked(), 'at' => $at];
    });

    $page = visit('/signed-in-on-github-for-the-test')->assertSee('Signed in.');
    $page->page()->context()->addInitScript(WATCHES_THE_PAGE);
    $page->navigate('/github/repositories')->assertPathIs('/github/repositories');

    untilTheWaitShows($page, 'document.querySelector(".fi-ta-table tbody tr:first-child a.trama-ta-row-link") !== null && window.Livewire !== undefined', 'the list');

    $calls = [];
    $page->click('.fi-ta-table tbody tr:first-child td:first-child a.trama-ta-row-link');

    $measured = itShowedItsStructureFirst($page, $calls, '/repos/acme/loom', 'github/repositories/acme/loom');

    $page->assertPathIs('/github/repositories/acme/loom')->assertSeeIn('.fi-header-heading', 'acme/loom')->assertNoJavaScriptErrors();

    fwrite(STDERR, "\nThe page of a repository, GitHub answering in ".SLOW_RECORD.' ms: '.json_encode($measured)."\n");
});

it('shows the title and the skeletons of a customer opened over the list before the API answers, calls nothing to open it, and the record arrives without moving anything', function (): void {
    Route::middleware('web')->group(AdminPanel::routes());
    app('router')->getRoutes()->refreshNameLookups();

    $calls = [];
    // The demo API is asked for real: the record of the customer waits first, and every call is noted as it leaves.
    Http::fake(function (ApiRequest $request) use (&$calls) {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        if ($request->method() === 'GET' && $path === '/customers/2') {
            usleep(SLOW_RECORD * 1000);
        }

        $calls[] = ['path' => $path, 'by' => request()->path(), 'methods' => methodsAsked(), 'at' => microtime(true) * 1000];

        return null;
    });

    $page = visit('/admin/login');
    $page->page()->context()->addInitScript(WATCHES_THE_PAGE);
    $page->navigate('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers');

    untilTheWaitShows($page, 'document.querySelector(".fi-ta-table tbody tr:nth-child(2) a.trama-ta-row-link") !== null && window.Livewire !== undefined', 'the list');

    $calls = [];
    $page->click('.fi-ta-table tbody tr:nth-child(2) td:first-child a.trama-ta-row-link');

    $measured = itShowedItsStructureFirst($page, $calls, '/customers/2', 'admin/customers/2');

    // The form of the same customer was a skeleton too, and loaded with the display, from the one call.
    untilTheWaitShows($page, 'document.querySelector(".trama-form-block:not(.trama-skeleton) #over-form2-name") !== null', 'the form');

    // Opened over the list: the address is the one of the list.
    $page->assertPathIs('/admin/customers')->assertSeeIn('#trama-over-heading', 'Customer 2')->assertNoJavaScriptErrors();

    fwrite(STDERR, "\nThe page of a customer opened over the list, the demo API answering after ".SLOW_RECORD.' ms: '.json_encode($measured)."\n");
});
