<?php

declare(strict_types=1);

use App\GitHub\GitHubApiContract;
use App\GitHub\Issues\Issue;
use App\GitHub\Issues\IssueSource;
use App\GitHub\Repositories\Repository;
use App\GitHub\Repositories\RepositorySource;
use App\Panels\GitHubPanel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiResponse;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\DataContext;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\Sources;
use Trama\Data\User;
use Trama\Record\ListAnswer;
use Trama\Record\Recording;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\GitHubRecordings;

/*
 * The panel of the demo over the REST API of GitHub, as it is written there:
 * a contract, an authenticator, two sources and two tables of a project,
 * with nothing of GitHub in the framework. No test asks GitHub: they run
 * over answers recorded by hand, in demo/tests/GitHub/recordings.
 */

const GITHUB_SECRET = 'the-secret-of-the-oauth-app-41c7';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(GitHubPanel::routes());

    $_ENV['GITHUB_CLIENT_ID'] = 'the-id-of-the-oauth-app';
    $_ENV['GITHUB_CLIENT_SECRET'] = GITHUB_SECRET;
});

afterEach(function (): void {
    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);
});

function recordings(): GitHubRecordings
{
    return new GitHubRecordings;
}

/** What GitHub answered in a recording, as a contract receives it. */
function recorded(string $name): ApiResponse
{
    $recording = recordings()->of($name);

    return new ApiResponse($recording['status'], $recording['body'], $recording['headers']);
}

/** Somebody signed in to the panel over GitHub, with a token of the test. */
function signedInOnGitHub(): Session
{
    $session = new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo', 'read:org']);

    session()->put(PanelSessions::key('github'), app(PanelSessions::class)->sealed($session));

    return $session;
}

/**
 * The paths GitHub was asked under /repos, in order.
 *
 * @return list<string>
 */
function pathsAskedOfGitHubForARepository(): array
{
    $paths = [];

    foreach (Http::recorded() as [$request]) {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        if (str_starts_with($path, '/repos/')) {
            $paths[] = $path;
        }
    }

    return $paths;
}

/**
 * The query of each call GitHub received at a path, in order.
 *
 * @return list<array<string, mixed>>
 */
function askedOfGitHub(string $path): array
{
    $asked = [];

    foreach (Http::recorded() as [$request]) {
        if (parse_url($request->url(), PHP_URL_PATH) === $path) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            $asked[] = $query;
        }
    }

    return $asked;
}

// The recordings

it('has every recorded answer written in the shape it names, with invented data only', function (string $name): void {
    $recording = recordings()->of($name);

    expect($recording['documented_at'])->toStartWith('https://docs.github.com/')
        ->and($recording['request'][0])->toBeIn(['GET', 'POST'])
        ->and($recording['request'][1])->toMatch('#^https://(api\.)?github\.com/#')
        ->and($recording['status'])->toBeInt()
        // Every account, organisation and repository is of Acme.
        ->and(preg_match_all('#github\.com/(?:repos/|users/)?([a-z-]+)#', json_encode($recording, JSON_UNESCAPED_SLASHES), $found))->toBeInt()
        ->and(array_diff(array_unique($found[1]), ['acme', 'acme-ana', 'acme-rui', 'user', 'issues', 'orgs', 'login', 'rest', 'en', 'search']))->toBe([]);
})->with(fn (): array => (new GitHubRecordings)->names());

// The contract

it('asks GitHub with its token in a header, the media type and the version of the API GitHub documents', function (): void {
    $contract = app(GitHubApiContract::class);

    expect($contract->baseUrl())->toBe('https://api.github.com')
        ->and($contract->headers(new Session('a-token-of-the-test', null, new User('1', 'Ana', username: 'acme-ana'), [])))->toBe([
            'Authorization' => 'Bearer a-token-of-the-test',
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2026-03-10',
        ])
        // Nothing secret goes in a query: nothing is hidden. A list asked with no size asks for 100, the most GitHub answers.
        ->and($contract->config(new ApiConfig)->request->url->resolvedHiddenKeys())->toBe([])
        ->and($contract->config(new ApiConfig)->request->resolvedPageSize())->toBe(100);
});

it('asks for a list the way GitHub names things: each filter under its name, sort and direction, per_page, and the page the answer before gave', function (): void {
    $contract = app(GitHubApiContract::class);

    expect($contract->listQuery(new Criteria(pageSize: 30)))->toBe(['per_page' => 30])
        ->and($contract->listQuery(new Criteria(filters: ['visibility' => 'private', 'unused' => null], orderBy: 'pushed', orderDir: SortDirection::Descending, pageSize: 30, cursor: '3')))
        ->toBe(['visibility' => 'private', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => 30, 'page' => '3'])
        ->and($contract->listQuery(new Criteria(orderBy: 'full_name')))->toBe(['sort' => 'full_name', 'direction' => 'asc']);
});

it('reads the next and the previous page of a list from the Link header, wherever the page is, and counts nothing', function (string $recording, ?CursorPagination $pagination, int $records): void {
    $list = app(GitHubApiContract::class)->readList(recorded($recording));

    expect($list->pagination)->toEqual($pagination)
        ->and($list->items)->toHaveCount($records)
        // GitHub says nothing of what the person may do with the list itself.
        ->and($list->can)->toBe([]);
})->with([
    'the first page' => ['user-repos-first-page', new CursorPagination(next: '2', previous: null), 2],
    'a page in the middle' => ['user-repos-middle-page', new CursorPagination(next: '3', previous: '1'), 2],
    'the last page' => ['user-repos-last-page', new CursorPagination(next: null, previous: '2'), 1],
    'a list that fits in one page: no header, not cut in pages' => ['user-repos-single-page', null, 2],
    'an empty list' => ['issues-none', null, 0],
]);

it('reads a record as a flat object, and what the person may do with it from "permissions", as GitHub writes it', function (): void {
    $list = app(GitHubApiContract::class)->readList(recorded('user-repos-first-page'));

    expect($list->items[0]->attributes['full_name'])->toBe('acme/loom')
        ->and($list->items[0]->version)->toBeNull()
        ->and($list->items[0]->can)->toBe(['admin' => false, 'maintain' => false, 'push' => true, 'triage' => true, 'pull' => true])
        ->and($list->items[1]->can['admin'])->toBeTrue()
        // An issue has no "permissions": nothing is said, so nothing is allowed.
        ->and(app(GitHubApiContract::class)->readList(recorded('issues-open'))->items[0]->can)->toBe([]);
});

it('reads an error of GitHub as its message, and a limit of requests that ran out in plain words with the time it starts again', function (): void {
    $contract = app(GitHubApiContract::class);

    expect($contract->readError(recorded('error-unauthenticated'))->message)->toBe('Bad credentials')
        ->and($contract->readError(recorded('error-not-found'))->message)->toBe('Not Found')
        ->and($contract->readError(recorded('error-rate-limit'))->message)->toBe('GitHub answers no more requests of this account until 12:00. Its limit of requests for this hour ran out.')
        // A 403 that is not about the limit is what GitHub wrote.
        ->and($contract->readError(new ApiResponse(403, ['message' => 'Resource not accessible by integration'], ['x-ratelimit-remaining' => '4999']))->message)->toBe('Resource not accessible by integration')
        ->and($contract->readError(new ApiResponse(502, [], []))->message)->toBe('');
});

// A source with a contract of its own

it('takes a source with a contract of its own to the query its API receives, and to what the record of the call shows', function (): void {
    recordings()->answer();

    $recording = aRecording();
    $source = app(Sources::class)->of(RepositorySource::class, new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo']), $recording);

    $repositories = $source->list(new DataContext(null), new Criteria(filters: ['visibility' => 'private'], orderBy: 'pushedAt', orderDir: SortDirection::Descending, pageSize: 30));

    // The API of this source, with the headers and the names of its contract, and no other.
    Http::assertSentCount(1);
    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect($request->method())->toBe('GET')
            ->and(strtok($request->url(), '?'))->toBe('https://api.github.com/user/repos')
            ->and($query)->toBe(['visibility' => 'private', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => '30'])
            ->and($request->header('Authorization'))->toBe(['Bearer a-token-of-the-test'])
            ->and($request->header('X-GitHub-Api-Version'))->toBe(['2026-03-10'])
            ->and(implode(', ', $request->header('Accept')))->toContain('application/vnd.github+json');

        return true;
    });

    $call = $recording->record([])->apiCalls[0];

    expect($repositories->items)->toHaveCount(2)
        ->and($call->source)->toBe(RepositorySource::class)
        ->and($call->path)->toBe('/user/repos')
        ->and($call->query)->toBe('visibility=private&sort=pushed&direction=desc&per_page=30')
        ->and($call->status)->toBe(200)
        // The record shows what Trama itself set, never a header of the contract: no token, no version.
        ->and(array_keys($call->sentHeaders))->toBe(['Accept', 'traceparent'])
        ->and($call->answer)->toEqual(new ListAnswer(
            bytes: $call->answer->bytes,
            fields: array_keys(recordings()->of('user-repos-single-page')['body'][0]),
            records: 2,
            pagination: null,
            can: [],
        ))
        ->and(serialize($recording->record([])))->not->toContain('a-token-of-the-test');
});

// The sources

it('lists the repositories of the person as models, with what they may do in each read from the permissions of GitHub', function (): void {
    recordings()->answer();

    $source = app(Sources::class)->of(RepositorySource::class, signedInOnGitHub(), aRecording());
    $page = $source->list(new DataContext(null), new Criteria(pageSize: 2));

    expect($page->pagination)->toEqual(new CursorPagination(next: '2', previous: null))
        ->and($page->items[0])->toBeInstanceOf(Repository::class)
        ->and([$page->items[0]->id, $page->items[0]->fullName, $page->items[0]->owner, $page->items[0]->visibility, $page->items[0]->language, $page->items[0]->access, $page->items[0]->pushedAt?->format('Y-m-d H:i P')])
        ->toBe(['4101', 'acme/loom', 'acme', 'public', 'PHP', 'Write', '2026-12-01 10:22 +00:00'])
        // A private repository of the person, with no language and nobody having pushed to it.
        ->and([$page->items[1]->fullName, $page->items[1]->owner, $page->items[1]->visibility, $page->items[1]->language, $page->items[1]->access, $page->items[1]->pushedAt])
        ->toBe(['acme-ana/notes', 'acme-ana', 'private', '', 'Admin', null])
        ->and($page->items[0]->meta->can('push'))->toBeTrue()
        ->and($page->items[0]->meta->can('admin'))->toBeFalse();

    // The page the answer gave is asked for as it came, and the sort by the words of GitHub.
    $source->list(new DataContext(null), new Criteria(orderBy: 'fullName', pageSize: 2, cursor: '2'));
    $source->list(new DataContext(null), new Criteria(orderBy: 'pushedAt', orderDir: SortDirection::Descending, pageSize: 2));

    expect(askedOfGitHub('/user/repos'))->toBe([
        ['per_page' => '2'],
        ['sort' => 'full_name', 'direction' => 'asc', 'per_page' => '2', 'page' => '2'],
        ['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '2'],
    ]);
});

it('lists the issues of the person, says which of them is a pull request, and asks for everything when a filter is blank', function (): void {
    recordings()->answer();

    $source = app(Sources::class)->of(IssueSource::class, signedInOnGitHub(), aRecording());
    $open = $source->list(new DataContext(null), new Criteria(filters: ['state' => 'open'], pageSize: 30));

    expect($open->items)->toHaveCount(3)
        ->and($open->items[0])->toBeInstanceOf(Issue::class)
        ->and(array_map(static fn (Issue $issue): array => [$issue->title, $issue->repository, $issue->kind, $issue->state, $issue->updatedAt->format('Y-m-d H:i')], $open->items))->toBe([
            ['The shuttle jams on a long thread', 'acme/loom', 'Issue', 'open', '2026-12-03 14:10'],
            ['Free the shuttle before each pass', 'acme/loom', 'Pull request', 'open', '2026-12-02 09:45'],
            ['Document the warp tension', 'acme/warp', 'Issue', 'open', '2026-11-27 17:30'],
        ])
        ->and($open->pagination)->toEqual(new CursorPagination(next: '2', previous: null));

    // With GitHub, saying nothing is not asking for everything: a blank filter is sent as "all".
    $source->list(new DataContext(null), new Criteria(pageSize: 30));
    $source->list(new DataContext(null), new Criteria(filters: ['filter' => 'created', 'state' => 'closed'], orderBy: 'updatedAt', pageSize: 30));

    expect(askedOfGitHub('/issues'))->toBe([
        ['filter' => 'all', 'state' => 'open', 'per_page' => '30'],
        ['filter' => 'all', 'state' => 'all', 'per_page' => '30'],
        ['filter' => 'created', 'state' => 'closed', 'sort' => 'updated', 'direction' => 'asc', 'per_page' => '30'],
    ]);
});

it('says the repository of each issue of one repository, which its list does not repeat', function (): void {
    recordings()->answer();

    $source = app(Sources::class)->of(IssueSource::class, signedInOnGitHub(), aRecording());
    $issues = $source->list(new DataContext(null), new Criteria(filters: ['repository' => 'acme/loom'], pageSize: 10));

    expect($issues->items)->not->toBe([])
        ->and(array_unique(array_map(static fn (Issue $issue): string => $issue->repository, $issues->items)))->toBe(['acme/loom']);
});

it('throws what each refusal of GitHub is, with the words of the contract', function (string $recording, string $exception, string $message): void {
    recordings()->answer(['/user/repos' => $recording]);

    $source = app(Sources::class)->of(RepositorySource::class, signedInOnGitHub(), $record = aRecording());

    expect(fn () => $source->list(new DataContext(null), new Criteria(pageSize: 30)))->toThrow($exception, $message);

    $call = $record->record([])->apiCalls[0];

    expect($call->problem)->toBe($message)
        ->and($call->answer)->toBeNull();
})->with([
    'a token GitHub no longer takes' => ['error-unauthenticated', UnauthenticatedException::class, 'Bad credentials'],
    'the limit of requests ran out' => ['error-rate-limit', ForbiddenException::class, 'GitHub answers no more requests of this account until 12:00. Its limit of requests for this hour ran out.'],
    'something that is not there' => ['error-not-found', NotFoundException::class, 'Not Found'],
]);

// The pages

it('opens the repositories at their address, with the menu, the sorts, the filters and the next page GitHub said', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/repositories');

    expect($html)->toContain('Repositories', 'Issues', 'acme/loom', 'acme-ana/notes', 'Private', 'Write', 'Admin', 'Dec 1, 2026, 10:22')
        ->toContain('wire:click="sortBy(&quot;fullName&quot;)"', 'wire:click="sortBy(&quot;pushedAt&quot;)"')
        ->not->toContain('sortBy(&quot;owner&quot;)', 'sortBy(&quot;language&quot;)')
        ->toContain('for="filter-visibility"', 'for="filter-owner"', 'trama-debug-bar')
        // Previous and next, with no numbers and no total: GitHub counts nothing.
        ->toContain('rel="next" wire:click="goToCursor(&quot;2&quot;)"')
        ->not->toContain('fi-pagination-items', 'results');

    // The ones pushed to last first, ten at a time: the order and the size the table starts with.
    expect(askedOfGitHub('/user/repos'))->toBe([['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '10']]);

    // The page a link names: its cursor is the number GitHub gave.
    $middle = seen('/github/repositories?cursor=2');

    expect($middle)->toContain('acme/shuttle', 'acme/warp', 'rel="prev" wire:click="goToCursor(&quot;1&quot;)"', 'rel="next" wire:click="goToCursor(&quot;3&quot;)"')
        ->not->toContain('acme/loom');

    // Filtered by visibility: one page, so no pagination at all.
    $private = seen('/github/repositories?filter[visibility]=private&sort=pushedAt&dir=desc');

    expect($private)->toContain('acme-ana/notes', 'acme/warp')->not->toContain('acme/loom', 'goToCursor')
        ->and(askedOfGitHub('/user/repos')[2])->toBe(['visibility' => 'private', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => '10']);
});

it('makes each row of the repositories, and of the ones of the dashboard, a link to the page of its repository', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    expect(seen('/github/repositories'))
        ->toContain('<a class="trama-ta-row-link" href="/github/repositories/acme/loom" aria-labelledby="trama-row-0"></a>')
        ->toContain('<a class="trama-ta-row-link" href="/github/repositories/acme-ana/notes" aria-labelledby="trama-row-1"></a>')
        ->and(seen('/github'))->toContain('<a class="trama-ta-row-link" href="/github/repositories/acme/loom" aria-labelledby="trama-row-0"></a>');
});

it('opens the page of a repository at the address of its owner and its name, its title read from the address and its display from GitHub, asked once', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    // The page draws at once: its title is its address, and GitHub was not asked for the repository yet.
    $this->get('/github/repositories/acme/loom')
        ->assertOk()
        ->assertSee('<title>acme/loom - GitHub</title>', escape: false)
        ->assertSee('<h1 class="fi-header-heading">acme/loom</h1>', escape: false)
        ->assertSee('Last push');

    expect(askedOfGitHub('/repos/acme/loom'))->toBe([]);

    // Its display, once seen: what the list already brings of a repository.
    $html = seen('/github/repositories/acme/loom');

    expect($html)->toContain('Name', 'loom', 'Description', 'The loom of Acme.', 'Language', 'PHP', 'Visibility', 'Public', 'Stars', '14', 'Last push', 'Dec 1, 2026, 10:22')
        ->and(askedOfGitHub('/repos/acme/loom'))->toBe([[]]);
});

it('shows on the page of a repository its name leading to GitHub, its last push from now, and its README in Markdown', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/repositories/acme/loom');

    // The name leads to the page GitHub sends for the repository, another site: in a new tab.
    expect($html)->toContain('<a class="trama-link" href="https://github.com/acme/loom" target="_blank" rel="noopener noreferrer">loom</a>')
        // The last push, from now, the whole date in a time element.
        ->and($html)->toMatch('#<time datetime="2026-12-01T\d\d:22:\d\d[+-]\d\d:\d\d" title="Dec 1, 2026, \d+:22[^"]*">[^<]+ ago<span class="fi-sr-only">#u')
        // The README, drawn from its Markdown, the HTML written in it shown as text.
        ->and($html)->toContain('README', '<h1>Loom</h1>', '<strong>wool</strong>', '<code class="language-sh">make loom', '<th align="right">Metres a day</th>', 'type="checkbox"', '&lt;b&gt;this stays text&lt;/b&gt;')
        ->and($html)->not->toContain('<b>this stays text</b>')
        // The description stays a text.
        ->and($html)->toContain('The loom of Acme.')
        ->and(askedOfGitHub('/repos/acme/loom/readme'))->toBe([[]]);
});

it('shows a dash for the README of a repository that has none, which GitHub answers with 404', function (): void {
    recordings()->answer(instead: ['/repos/acme/loom/readme' => 'error-not-found']);
    signedInOnGitHub();

    $html = seen('/github/repositories/acme/loom');

    expect($html)->toContain('README')
        ->not->toContain('trama-block-failed')
        ->and(askedOfGitHub('/repos/acme/loom/readme'))->toBe([[]]);
});

it('finds one repository by its owner and its name, with GET /repos/{owner}/{name}', function (): void {
    recordings()->answer();

    $repository = app(Sources::class)->of(RepositorySource::class, signedInOnGitHub(), aRecording())->find(new DataContext(null), 'acme/loom', new Criteria);

    expect($repository)->toBeInstanceOf(Repository::class)
        ->and([$repository->id, $repository->fullName, $repository->name, $repository->description, $repository->stars, $repository->visibility])
        ->toBe(['4101', 'acme/loom', 'loom', 'The loom of Acme.', 14, 'public'])
        ->and(pathsAskedOfGitHubForARepository())->toBe(['/repos/acme/loom']);
});

it('opens the issues on the open ones, with the pull requests said to be so, and asks for all of them once cleared', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/issues');

    expect($html)->toContain('The shuttle jams on a long thread', 'Pull request', 'acme/warp', 'trama-ta-filters-clear', "selectedLabel: 'Open'", 'Whose')
        ->toContain('wire:click="sortBy(&quot;updatedAt&quot;)"')
        ->and(askedOfGitHub('/issues'))->toBe([['filter' => 'all', 'state' => 'open', 'per_page' => '10']]);

    // Cleared, as the address says after "Clear": every state, said to GitHub in its own word.
    seen('/github/issues?filter[state]=');

    // The closed ones the person created, and a filter that matches nothing.
    $closed = seen('/github/issues?filter[state]=closed&filter[filter]=created');
    $none = seen('/github/issues?filter[filter]=mentioned');

    expect(array_slice(askedOfGitHub('/issues'), 1))->toBe([
        ['filter' => 'all', 'state' => 'all', 'per_page' => '10'],
        ['filter' => 'created', 'state' => 'closed', 'per_page' => '10'],
        ['filter' => 'mentioned', 'state' => 'open', 'per_page' => '10'],
    ])
        ->and($closed)->toContain('The loom squeaks', 'Closed')->not->toContain('goToCursor')
        ->and($none)->toContain('No results', 'Clear filters');
});

it('sends the person to sign in again when GitHub no longer takes the token', function (): void {
    recordings()->answer(['/user/repos' => 'error-unauthenticated']);
    signedInOnGitHub();

    // The page opens; a part of it, as it loads, is refused, and its answer sends the person to sign in.
    $page = (string) $this->get('/github')->assertOk()->getContent();
    $redirects = array_map(static fn (array $block): mixed => load($block)->json('components.0.effects.redirect'), lazyBlocksOf($page));

    expect(array_filter($redirects))->not->toBe([])
        ->and(session()->has(PanelSessions::key('github')))->toBeFalse();

    $this->get('/github')->assertRedirect('/github/login?redirectTo=%2Fgithub');
});

// Signing in

it('says what to set, and where, when the application has no OAuth App, and sends nobody anywhere', function (): void {
    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);
    Http::fake();

    $this->get('/github')->assertRedirect('/github/login?redirectTo=%2Fgithub');

    $this->get('/github/login')
        ->assertOk()
        ->assertSee('This panel is not set up yet')
        ->assertSee('GITHUB_CLIENT_ID')
        ->assertSee('GITHUB_CLIENT_SECRET')
        ->assertSee('demo/.env')
        ->assertSee('http://localhost/github/login/callback')
        ->assertDontSee('login/redirect');

    // Whoever asks for the way out all the same is brought back to that page, and so is a return nobody was sent for.
    $this->get('/github/login/redirect')->assertRedirect('http://localhost/github/login');
    $this->get('/github/login/callback?code=anything&state=anything')->assertRedirect('/github/login');

    Http::assertNothingSent();

    // With only one of the two, it is still not set up.
    $_ENV['GITHUB_CLIENT_ID'] = 'the-id-of-the-oauth-app';

    $this->get('/github/login')->assertOk()->assertSee('This panel is not set up yet');
});

it('sends the person to GitHub with the id of the OAuth App, the address to come back to, full access and a state, and never the secret', function (): void {
    $this->get('/github/login')->assertOk()->assertSee('/github/login/redirect')->assertDontSee('This panel is not set up yet');

    $location = (string) $this->get('/github/login/redirect')->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    expect(strtok($location, '?'))->toBe('https://github.com/login/oauth/authorize')
        ->and(array_keys($sent))->toBe(['client_id', 'redirect_uri', 'scope', 'state'])
        ->and($sent['client_id'])->toBe('the-id-of-the-oauth-app')
        ->and($sent['redirect_uri'])->toBe('http://localhost/github/login/callback')
        ->and($sent['scope'])->toBe('repo read:org')
        ->and($sent['state'])->toMatch('/^[A-Za-z0-9]{40}$/')
        ->and($location)->not->toContain(GITHUB_SECRET);
});

it('signs in whoever comes back from GitHub with the state that left: the code is exchanged, and GitHub says who it is', function (): void {
    recordings()->answer();

    $location = (string) $this->get('/github/login/redirect')->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    $this->get('/github/login/callback?'.http_build_query(['code' => 'a-good-code', 'state' => $sent['state']]))->assertRedirect('/github');

    $session = app(PanelSessions::class)->of(app('request'), 'github');

    expect($session?->token)->toBe('recorded-token-of-acme-ana')
        // No end, and nothing to exchange it for.
        ->and($session?->expiresAt)->toBeNull()
        ->and($session?->scopes)->toBe(['repo', 'read:org'])
        // This person shows a name and no email.
        ->and([$session?->user->id, $session?->user->name, $session?->user->email, $session?->user->username])->toBe(['9001', 'Ana of Acme', null, 'acme-ana']);

    $calls = array_map(static fn (array $call): array => [$call[0]->method(), strtok($call[0]->url(), '?')], Http::recorded()->all());

    expect($calls)->toBe([['POST', 'https://github.com/login/oauth/access_token'], ['GET', 'https://api.github.com/user']]);

    [$exchange, $who] = [Http::recorded()[0][0], Http::recorded()[1][0]];

    expect($exchange->data())->toBe(['client_id' => 'the-id-of-the-oauth-app', 'client_secret' => GITHUB_SECRET, 'code' => 'a-good-code', 'redirect_uri' => 'http://localhost/github/login/callback'])
        ->and($exchange->header('Accept'))->toBe(['application/json'])
        ->and($who->header('Authorization'))->toBe(['Bearer recorded-token-of-acme-ana'])
        ->and($who->header('X-GitHub-Api-Version'))->toBe(['2026-03-10']);

    // What waits for the next page has the two calls, and nothing of the secret, the code or the token.
    $record = Recording::of(app('request'))?->record([]);

    expect(array_map(static fn ($call): array => [$call->method, $call->path, $call->status], $record?->apiCalls ?? []))->toBe([['POST', '/login/oauth/access_token', 200], ['GET', '/user', 200]])
        ->and(serialize($record).serialize(session()->get('trama.led-here.github')))->not->toContain(GITHUB_SECRET, 'a-good-code', 'recorded-token-of-acme-ana');
});

it('signs nobody in on a return whose state is not the one that left, and asks GitHub nothing', function (): void {
    recordings()->answer();

    $this->get('/github/login/redirect')->assertRedirect();
    $this->get('/github/login/callback?code=a-good-code&state=not-the-state-that-left')->assertRedirect('/github/login');

    Http::assertNothingSent();

    expect(session()->has(PanelSessions::key('github')))->toBeFalse();

    // And the state is good for one return: the right one, now, is too late.
    $this->get('/github/login')->assertOk()->assertSee('trama-login-error', escape: false);
});

it('signs nobody in when GitHub refuses the code, and says so on the login page in words of its own', function (): void {
    recordings()->answer();

    $location = (string) $this->get('/github/login/redirect')->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    $this->get('/github/login/callback?'.http_build_query(['code' => 'a-code-that-is-too-old', 'state' => $sent['state']]))->assertRedirect('/github/login');

    expect(session()->has(PanelSessions::key('github')))->toBeFalse()
        // GitHub was asked once, for the exchange, and never for who it is.
        ->and(array_map(static fn (array $call): string => (string) parse_url($call[0]->url(), PHP_URL_PATH), Http::recorded()->all()))->toBe(['/login/oauth/access_token']);

    $this->get('/github/login')->assertOk()->assertSee('GitHub did not accept the return of this login. Try again.');

    // A return with no code at all, as when the person did not allow the access.
    $location = (string) $this->get('/github/login/redirect')->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    $this->get('/github/login/callback?'.http_build_query(['error' => 'access_denied', 'state' => $sent['state']]))->assertRedirect('/github/login');
    $this->get('/github/login')->assertOk()->assertSee('GitHub sent nobody back signed in.');
});
