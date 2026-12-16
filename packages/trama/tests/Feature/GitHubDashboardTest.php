<?php

declare(strict_types=1);

use App\GitHub\Activity\ActivitySource;
use App\GitHub\Commits\CommitSource;
use App\GitHub\GitHubSearchApiContract;
use App\GitHub\PullRequests\PullRequestSource;
use App\GitHub\Repositories\PushedRepositorySource;
use App\GitHub\SessionWithoutLogin;
use App\Panels\GitHubPanel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Api\ApiResponse;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\DataContext;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\Sources;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;

/*
 * The dashboard of the panel over GitHub, and its two lists after they were
 * seen against the real API: the repositories with a filter of the owner and
 * the avatar of each owner, the issues with a filter of the repository, and
 * the size of a page the person chooses. Over the recorded answers: no test
 * asks GitHub.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(GitHubPanel::routes());

    $_ENV['GITHUB_CLIENT_ID'] = 'the-id-of-the-oauth-app';
    $_ENV['GITHUB_CLIENT_SECRET'] = 'a-secret-of-the-test';

    // The commits of seven days are counted from today.
    $this->travelTo(new DateTimeImmutable('2026-12-11 10:00:00'));
});

afterEach(function (): void {
    unset($_ENV['GITHUB_CLIENT_ID'], $_ENV['GITHUB_CLIENT_SECRET']);
});

/** The paths GitHub was asked, in order. */
function pathsAskedOfGitHub(): array
{
    return array_map(static fn (array $call): string => (string) parse_url($call[0]->url(), PHP_URL_PATH), Http::recorded()->all());
}

// The dashboard

it('opens the dashboard at once with the skeleton of each part, asking GitHub nothing until a part is seen', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $page = (string) $this->get('/github')->assertOk()->getContent();

    // Five parts load apart; the two of the account wait for it, as their skeletons, to load together.
    expect(lazyBlocksOf($page))->toHaveCount(5)
        ->and(waitingBlocksOf($page))->toHaveCount(2)
        ->and(array_unique(array_column(waitingBlocksOf($page), 'event')))->toHaveCount(1)
        ->and(pathsAskedOfGitHub())->toBe([])
        ->and($page)->toContain('<h1 class="fi-header-heading">Dashboard</h1>', 'Login', 'Followers', '<h2 class="fi-section-header-heading">Commits</h2>');
});

it('shows on the dashboard, once each part is seen, the account, the repositories pushed to last, the organisations, the commits and the pull requests', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github');

    expect($html)->toContain('<h1 class="fi-header-heading">Dashboard</h1>', 'Ana of Acme', 'acme-ana', 'Followers', 'Since')
        ->toContain('https://avatars.example.com/u/9001')
        ->toContain('<h2 class="fi-section-header-heading">Repositories in sight</h2>', '<h2 class="fi-section-header-heading">Organisations</h2>', '<h2 class="fi-section-header-heading">Commits</h2>', '<h2 class="fi-section-header-heading">Pull requests</h2>')
        ->toContain('acme/loom', 'acme/shuttle', 'acme/warp', 'acme/weft', 'Looms, shuttles and thread.', 'Tighten the warp', 'Free the shuttle before each pass')
        ->not->toContain('goToCursor')
        // Each part asked for itself: the account once. The login is in the session, as its username.
        ->and(array_count_values(pathsAskedOfGitHub()))->toEqual(['/user' => 1, '/user/repos' => 1, '/user/orgs' => 1, '/search/commits' => 2, '/users/acme-ana/events' => 1, '/search/issues' => 3])
        ->and(askedOfGitHub('/user/repos')[0])->toBe(['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '6'])
        ->and(askedOfGitHub('/user/orgs'))->toBe([['per_page' => '6']]);

    // The account at the left, two to three, and at its right a stack of the numbers of the activity and of the
    // account, in a row that stretches; the repositories and the organisations, three to two; the commits and the pull
    // requests, half and half. Every section of the page holds its block flush.
    expect($html)->toMatch('#<div class="trama-grid trama-grid-medium trama-vertical-align-stretch" style="--trama-grid-medium: 3">.*?Login.*?<div class="trama-grid-item trama-span-medium" style="--trama-span-medium: 2">\s*<div class="trama-container trama-stack">.*?Open pull requests.*?Public repositories#s')
        // The numbers of the account, in a section of three columns from Screen::Small; the repositories and the organisations, three to two; the commits and the pull requests, half and half.
        ->toContain('<div class="fi-section-content trama-section-content trama-grid trama-grid-small trama-align-center" style="--trama-grid-small: 3">', '--trama-grid-medium: 5', '--trama-span-medium: 3', '--trama-span-medium: 2', '<div class="trama-grid trama-grid-medium" style="--trama-grid-medium: 2">')
        ->and(substr_count($html, 'trama-section-flush'))->toBe(4);
});

it('draws the name of the account as a text with a grey bar of its size while the account loads, and no label', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $page = (string) $this->get('/github')->assertOk()->getContent();

    expect($page)->toContain('<div class="trama-display-piece"><span class="trama-display-size-large trama-large-display-size-extra-large trama-display-weight-normal trama-text-aligned trama-align-left"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></span></div>')
        ->not->toContain('Signed in as');
});

it('counts the activity of the person with three searches of one item each, the number first and its label under it', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();
    $activity = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    // The open pull requests in the colour of a warning and the commits in the colour of information, whatever their
    // number.
    expect($activity)->toMatch('#trama-label-below">\s*<dt class="trama-display-label">Open pull requests</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-color-warning">2</dd>#')
        // A review asked is something to do: it is in the colour of a warning.
        ->toMatch('#<dt class="trama-display-label">Reviews asked of me</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-color-warning">2</dd>#')
        ->toMatch('#<dt class="trama-display-label">Commits in 7 days</dt>\s*<dd class="trama-display-text trama-display-size-extra-large trama-display-color-info">17</dd>#')
        ->and(askedOfGitHub('/search/issues'))->toBe([['q' => 'type:pr is:open author:acme-ana', 'per_page' => '1'], ['q' => 'type:pr is:open review-requested:acme-ana', 'per_page' => '1']])
        ->and(askedOfGitHub('/search/commits'))->toBe([['q' => 'author:acme-ana author-date:>2026-12-04', 'per_page' => '1']])
        // The account is not asked: its number of repositories is in its own display.
        ->and(askedOfGitHub('/user'))->toBe([]);
});

it('draws the reviews asked in the colour of the text when none is asked', function (): void {
    Http::fake(fn (Request $request) => str_contains(urldecode($request->url()), 'review-requested:acme-ana')
        ? Http::response(['total_count' => 0, 'incomplete_results' => false, 'items' => []])
        : recordings()->response($request));
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();

    expect((string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html'))
        ->toMatch('#<dt class="trama-display-label">Reviews asked of me</dt>\s*<dd class="[^"]*trama-display-color-default">0</dd>#');
});

it('draws each owner and each organisation with its avatar: rounded for an organisation, round for a person', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github');

    expect($html)->toContain('<span class="trama-avatar trama-shape-rounded" aria-hidden="true"><span class="trama-avatar-initials">A</span><img class="trama-loading" src="https://avatars.example.com/u/7000"')
        ->toContain('<span class="trama-avatar trama-shape-circle" aria-hidden="true"><span class="trama-avatar-initials">AA</span><img class="trama-loading" src="https://avatars.example.com/u/9001"')
        // The avatar of the account, as wide as its column, over its initials, at the left of its name in a section of three columns; its name, read once, over two columns, large and extra large from a large screen, aligned left; then, the whole row, a section inside the section, of two columns, centered: its login and since when.
        ->toMatch('#<div class="trama-display-piece"><span class="trama-avatar trama-shape-circle trama-width" style="--trama-width: 100%" aria-hidden="true"><span class="trama-avatar-initials">AO</span><img class="trama-loading" src="https://avatars.example.com/u/9001" alt=""[^>]*></span></div>.*?<div class="trama-grid-item trama-span-base" style="--trama-span-base: 2">\s*.*?<div class="trama-display-piece"><span class="trama-display-size-large trama-large-display-size-extra-large trama-display-weight-normal trama-text-aligned trama-align-left">Ana of Acme</span></div>.*?<div class="trama-grid-item trama-grid-full">(?:\s|<!--.*?-->)*<section class="fi-section trama-section">.*?<div class="fi-section-content trama-section-content trama-grid trama-grid-base trama-align-center" style="--trama-grid-base: 2">.*?<dt class="trama-display-label">Login</dt>.*?<dt class="trama-display-label">Since</dt>#s')
        // No line in the card: the section inside it is what parts the login and since when from the name.
        ->not->toContain('trama-piece-separator')
        // Its login and since when it is on GitHub, muted.
        ->and(valuesDrawn($html)['Login'])->toBe(['trama-display-color-muted', 'acme-ana'])
        ->and(valuesDrawn($html)['Since'])->toBe(['trama-display-color-muted', 'Mar 2025'])
        // The three numbers of the account, muted too.
        ->and(valuesDrawn($html)['Public repositories'])->toBe(['trama-display-size-extra-large trama-display-color-muted', '3'])
        ->and(valuesDrawn($html)['Followers'])->toBe(['trama-display-size-extra-large trama-display-color-muted', '5'])
        ->and(valuesDrawn($html)['Following'])->toBe(['trama-display-size-extra-large trama-display-color-muted', '4'])
        // The numbers of the activity and of the account in the center of their section, which their texts inherit, and
        // the login and since when in the center of theirs: three sections, in the skeleton and once loaded; the six
        // numbers with their label under them. The section of the card says no horizontal alignment: its items fill
        // their cells.
        ->and(substr_count($html, 'trama-align-center" style="--trama-grid-'))->toBe(6)
        ->and(substr_count($html, '<div class="fi-section-content trama-section-content trama-grid trama-grid-base" style="--trama-grid-base: 3">'))->toBe(2)
        ->and(substr_count($html, '<dl class="trama-display-value trama-label-below">'))->toBe(12);
});

it('loads the commits of the person in every repository, found by the search of GitHub, each with its repository', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();

    // The fourth part: the commits.
    $loaded = load(lazyBlocksOf($html)[3]);
    $commits = (string) $loaded->json('components.0.effects.html');

    expect($commits)->toContain('Tighten the warp before weaving', 'Write down the sizes of the looms', 'acme-ana/notes', '2026-12-04')
        ->not->toContain('The thread slipped')
        // No repository comes chosen: the commits of every one.
        ->and(filtersOfTheBlock($loaded->json('components.0.snapshot')))->toBe(['repository' => ''])
        // The repositories of the select: the ones pushed to lately, one each, the latest first, and no other kind of event.
        ->and(optionsDrawn($commits, 'commit_filter-repository'))->toBe(['' => 'Repository', 'acme\\/loom' => 'acme\\/loom', 'acme-ana\\/notes' => 'acme-ana\\/notes'])
        ->and(askedOfGitHub('/search/commits'))->toBe([['q' => 'author:acme-ana', 'sort' => 'author-date', 'order' => 'desc', 'per_page' => '3']])
        ->and(askedOfGitHub('/users/acme-ana/events'))->toBe([['per_page' => '100']]);

    onTheTable($loaded->json('components.0.snapshot'), 'applyFilters', ['repository' => 'acme/loom']);

    expect(askedOfGitHub('/search/commits')[1])->toBe(['q' => 'author:acme-ana repo:acme/loom', 'sort' => 'author-date', 'order' => 'desc', 'per_page' => '3']);
});

it('loads the open pull requests of the person in every repository, the ones updated last first, each with its repository', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();

    // The fifth part: the pull requests, their state a badge of the colour of what it means.
    $loaded = load(lazyBlocksOf($html)[4]);
    $pulls = (string) $loaded->json('components.0.effects.html');

    expect($pulls)->toContain('Free the shuttle before each pass', 'Keep the notes of each loom', 'acme/loom', 'acme-ana/notes')
        ->toContain('<span class="trama-badge trama-badge-success trama-piece-badge" title="Open">Open</span>', 'trama-choice-buttons')
        ->and(filtersOfTheBlock($loaded->json('components.0.snapshot')))->toBe(['state' => 'open'])
        ->and(askedOfGitHub('/search/issues'))->toBe([['q' => 'type:pr is:open author:acme-ana', 'sort' => 'updated', 'order' => 'desc', 'per_page' => '3']]);
});

it('says the state of the pull requests as a qualifier of the search, the ones the person opened', function (array $filters, string $q): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();
    $loaded = load(lazyBlocksOf($html)[4]);

    onTheTable($loaded->json('components.0.snapshot'), 'applyFilters', $filters);

    expect(askedOfGitHub('/search/issues')[1]['q'])->toBe($q);
})->with([
    'merged' => [['state' => 'merged'], 'type:pr is:merged author:acme-ana'],
    'closed' => [['state' => 'closed'], 'type:pr is:closed author:acme-ana'],
    'draft' => [['state' => 'draft'], 'type:pr draft:true author:acme-ana'],
    'no state: every state' => [['state' => ''], 'type:pr author:acme-ana'],
]);

/** A session kept before the username was kept: its user has an id, a name and an email, and nothing else. */
function signedInBeforeTheUsername(): void
{
    session()->put(PanelSessions::key('github'), [
        'token' => Crypt::encrypt('a-token-of-the-test'),
        'expires_at' => null,
        'user' => ['id' => '9001', 'name' => 'Ana of Acme', 'email' => 'ana@acme.example'],
        'scopes' => ['repo', 'read:org'],
    ]);
}

it('asks nothing of GitHub for the activity, the commits and the pull requests of a session with no login, and says why', function (Closure $signIn): void {
    recordings()->answer();
    $signIn();

    $html = (string) $this->get('/github')->assertOk()->getContent();
    $this->withoutExceptionHandling();

    foreach ([0 => 'ActivitySource', 3 => 'CommitSource', 4 => 'PullRequestSource'] as $part => $source) {
        expect(fn () => load(lazyBlocksOf($html)[$part]))
            ->toThrow(SessionWithoutLogin::class, 'needs the login of the account on GitHub, and the session has no username: it was kept before the login was. Nothing was asked of GitHub.');
    }

    // The account is asked, by its own part; the searches and the events are never.
    expect(array_filter(pathsAskedOfGitHub(), static fn (string $path): bool => str_starts_with($path, '/search/') || str_starts_with($path, '/users/')))->toBe([]);
})->with([
    'a session kept before the username was kept' => [fn () => signedInBeforeTheUsername()],
    'a user with an email and no username' => [fn () => session()->put(PanelSessions::key('github'), app(PanelSessions::class)->sealed(new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', 'ana@acme.example'), ['repo'])))],
]);

it('asks GitHub by the login of the session a source is handed, with no constructor of its own to keep it', function (string $class, Closure $ask, string $path, string $q): void {
    recordings()->answer();
    $session = new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo']);
    $source = app(Sources::class)->of($class, $session, aRecording());

    $ask($source, new DataContext($session));

    // The session is read from the context: the source is built by the constructor of ApiSource, and keeps nothing.
    expect(new ReflectionClass($class)->getConstructor()?->getDeclaringClass()->getName())->toBe(ApiSource::class)
        ->and(array_map(static fn (ReflectionProperty $property): string => $property->getName(), array_filter(new ReflectionClass($class)->getProperties(), static fn (ReflectionProperty $property): bool => $property->getDeclaringClass()->getName() === $class)))->toBe([])
        ->and(askedOfGitHub($path)[0]['q'])->toBe($q);
})->with([
    'the commits' => [CommitSource::class, fn (ApiSource $source, DataContext $context) => $source->list($context, new Criteria), '/search/commits', 'author:acme-ana'],
    'the pull requests' => [PullRequestSource::class, fn (ApiSource $source, DataContext $context) => $source->list($context, new Criteria), '/search/issues', 'type:pr author:acme-ana'],
    'the activity' => [ActivitySource::class, fn (ApiSource $source, DataContext $context) => $source->find($context, 'acme-ana', new Criteria), '/search/issues', 'type:pr is:open author:acme-ana'],
]);

it('refuses, before any call, the events of a person whose login is empty in their path', function (): void {
    recordings()->answer();
    $session = new Session('a-token-of-the-test', null, new User('9001', 'Ana of Acme', 'ana@acme.example'), ['repo']);
    $source = app(Sources::class)->of(PushedRepositorySource::class, $session, aRecording());

    expect(fn () => $source->list(new DataContext($session), new Criteria))->toThrow(SessionWithoutLogin::class)
        ->and(pathsAskedOfGitHub())->toBe([]);
});

it('shows the message of GitHub when the search answers no more, in the place of that part alone', function (): void {
    recordings()->answer(['/search/issues' => 'error-rate-limit']);
    signedInOnGitHub();

    $html = (string) $this->get('/github')->assertOk()->getContent();

    expect((string) load(lazyBlocksOf($html)[4])->json('components.0.effects.html'))->toContain('trama-block-failed', 'GitHub answers no more requests of this account until')
        ->and((string) load(lazyBlocksOf($html)[3])->json('components.0.effects.html'))->not->toContain('trama-block-failed');
});

it('asks a search of GitHub with every filter a qualifier of q, the free words as they are, sort and order, and the page', function (): void {
    $contract = app(GitHubSearchApiContract::class);

    expect($contract->listQuery(new Criteria(filters: ['type' => 'pr', 'is' => 'open', 'author' => 'acme-ana', 'q' => 'wider warp'], orderBy: 'updated', orderDir: SortDirection::Descending, pageSize: 10, cursor: '2')))
        ->toBe(['q' => 'type:pr is:open author:acme-ana wider warp', 'sort' => 'updated', 'order' => 'desc', 'per_page' => 10, 'page' => '2'])
        // A blank filter is left out; a value with a space is quoted; a boolean is written as GitHub writes it.
        ->and($contract->listQuery(new Criteria(filters: ['author' => 'acme-ana', 'repo' => null, 'q' => '', 'label' => 'needs review', 'draft' => true])))
        ->toBe(['q' => 'author:acme-ana label:"needs review" draft:true']);
});

it('reads the records of a search from its items, and the next page from the Link header', function (): void {
    $answer = recordings()->of('search-issues-prs');
    $list = app(GitHubSearchApiContract::class)->readList(new ApiResponse(200, $answer['body'], [
        'link' => '<https://api.github.com/search/issues?q=type%3Apr&per_page=10&page=2>; rel="next", <https://api.github.com/search/issues?q=type%3Apr&per_page=10&page=5>; rel="last"',
    ]));

    expect($list->items)->toHaveCount(2)
        ->and($list->items[0]->attributes['title'])->toBe('Free the shuttle before each pass')
        ->and($list->pagination)->toEqual(new CursorPagination(next: '2', previous: null))
        ->and(app(GitHubSearchApiContract::class)->readList(new ApiResponse(200, ['total_count' => 0, 'incomplete_results' => false, 'items' => []], []))->items)->toBe([]);
});

it('offers as repositories of the commits the ten pushed to last, one each, out of the last hundred events of every kind', function (): void {
    $events = [];

    foreach (range(1, 14) as $n) {
        $events[] = ['id' => (string) (100 + $n), 'type' => $n % 3 === 0 ? 'WatchEvent' : 'PushEvent', 'repo' => ['id' => $n, 'name' => 'acme/repo-'.$n, 'url' => 'https://api.github.com/repos/acme/repo-'.$n], 'created_at' => '2026-12-04T09:00:00Z'];
        // Every repository is pushed to twice.
        $events[] = ['id' => (string) (200 + $n), 'type' => 'PushEvent', 'repo' => ['id' => $n, 'name' => 'acme/repo-'.$n, 'url' => 'https://api.github.com/repos/acme/repo-'.$n], 'created_at' => '2026-12-04T08:00:00Z'];
    }

    Http::fake(fn (Request $request) => str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/users/acme-ana/events')
        ? Http::response($events)
        : recordings()->response($request));
    signedInOnGitHub();

    $commits = (string) load(lazyBlocksOf((string) $this->get('/github')->assertOk()->getContent())[3])->json('components.0.effects.html');

    expect(array_keys(optionsDrawn($commits, 'commit_filter-repository')))->toBe(['', ...array_map(static fn (int $n): string => 'acme\\/repo-'.$n, range(1, 10))]);
});

it('says why no organisation is listed: one that has not granted access to the app is left out by GitHub', function (): void {
    recordings()->answer(['/user/orgs' => 'user-orgs-none']);
    signedInOnGitHub();

    expect(seen('/github'))->toContain('Organisations that have not granted access to this app are not listed.', 'A member can ask an owner of the organisation to approve this app.')
        ->not->toContain('No organisations');
});

it('fails one part alone when GitHub refuses it: the others draw', function (): void {
    recordings()->answer(['/user/orgs' => 'error-rate-limit']);
    signedInOnGitHub();

    $html = seen('/github');

    expect($html)->toContain('GitHub answers no more requests of this account until 12:00 UTC.', 'Try again')
        ->toContain('Ana of Acme', 'acme/loom')
        ->and(substr_count($html, 'class="trama-block-failed"'))->toBe(1);
});

it('has the dashboard first in the menu, and the repositories at an address of their own', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github');

    expect($html)->toMatch('#Dashboard.*Repositories.*Issues#s')
        ->toContain('href="http://localhost/github/repositories"');
});

// The repositories

it('filters the repositories by owner: the person or one of their organisations, each a list of its own on GitHub', function (string $query, string $path, array $asked): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/repositories?'.$query);

    expect(optionsDrawn($html, 'filter-owner'))->toBe(['' => 'Any', 'acme-ana' => 'acme-ana', 'acme' => 'acme'])
        ->and(askedOfGitHub($path))->toBe([$asked]);
})->with([
    // The table starts with the ones pushed to last, ten at a time; GitHub sorts them by "pushed".
    'the person' => ['filter[owner]=acme-ana', '/user/repos', ['affiliation' => 'owner', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => '10']],
    'an organisation' => ['filter[owner]=acme', '/orgs/acme/repos', ['type' => 'all', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => '10']],
    'an organisation, private ones' => ['filter[owner]=acme&filter[visibility]=private', '/orgs/acme/repos', ['type' => 'private', 'sort' => 'pushed', 'direction' => 'desc', 'per_page' => '10']],
]);

it('lets the person choose the size of a page of the repositories, in the address', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/repositories?size=50');

    expect(sizesDrawn($html))->toBe(['sizes' => ['10', '25', '50', '100'], 'chosen' => '50'])
        ->and(askedOfGitHub('/user/repos')[0])->toBe(['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '50']);
});

// The issues

it('filters the issues by repository, asking the list of that repository, which has no "filter"', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    $html = seen('/github/issues?filter[repository]=acme/loom');

    expect($html)->toContain('The shuttle jams on a long thread')
        // Written in the page as JSON writes a slash.
        ->and(optionsDrawn($html, 'filter-repository'))->toBe(['' => 'Any', 'acme\/loom' => 'acme\/loom', 'acme-ana\/notes' => 'acme-ana\/notes'])
        ->and(askedOfGitHub('/repos/acme/loom/issues'))->toBe([['state' => 'open', 'per_page' => '10']])
        ->and(askedOfGitHub('/issues'))->toBe([]);
});

it('says whose issues of a repository by the login of the person, which it asks GitHub for', function (string $whose, array $asked): void {
    recordings()->answer();
    signedInOnGitHub();

    seen("/github/issues?filter[repository]=acme/loom&filter[filter]={$whose}");

    expect(askedOfGitHub('/repos/acme/loom/issues'))->toBe([$asked]);
})->with([
    'assigned to the person' => ['assigned', ['state' => 'open', 'assignee' => 'acme-ana', 'per_page' => '10']],
    'created by the person' => ['created', ['state' => 'open', 'creator' => 'acme-ana', 'per_page' => '10']],
    'mentioning the person' => ['mentioned', ['state' => 'open', 'mentioned' => 'acme-ana', 'per_page' => '10']],
]);

it('lets the person choose the size of a page of the issues', function (): void {
    recordings()->answer();
    signedInOnGitHub();

    seen('/github/issues?size=100');

    expect(askedOfGitHub('/issues'))->toBe([['filter' => 'all', 'state' => 'open', 'per_page' => '100']]);
});
