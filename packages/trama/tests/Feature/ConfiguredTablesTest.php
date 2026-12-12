<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiConfigs;
use Trama\Data\Api\Apis;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Instantiator;
use Trama\Record\RequestRecord;
use Trama\Record\TramaMethodCall;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\Table\TableConfigs;
use Trama\Screen\Table\TableFilters;
use Trama\Tests\Fixtures\Configured\ChangingTable;
use Trama\Tests\Fixtures\Configured\ChoicesTable;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\GroupedTable;
use Trama\Tests\Fixtures\Configured\MissingPropertyTable;
use Trama\Tests\Fixtures\Configured\NamedTable;
use Trama\Tests\Fixtures\Configured\OldSizeTable;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\GroupSource;

/*
 * A table says its choices in config(): the size of a page, whether the
 * person moves between pages, when its filters apply. A contract of an API
 * says its own in config() too. And a select of a filter may take its options
 * from a source, read once for the request. Against the demo API: 64
 * customers in three groups, 16 of them in the first, Retail.
 */

const PLANTED_IN_A_CHOICE = 'planted-in-a-choice-71bd';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * The path and the query of every call to an API from here on.
 *
 * @return ArrayObject<int, array{string, array<string, mixed>}>
 */
function callsFromHere(): ArrayObject
{
    /** @var ArrayObject<int, array{string, array<string, mixed>}> $calls */
    $calls = new ArrayObject;

    Event::listen(function (RequestSending $event) use ($calls): void {
        parse_str((string) parse_url($event->request->url(), PHP_URL_QUERY), $query);

        $calls[] = [(string) parse_url($event->request->url(), PHP_URL_PATH), $query];
    });

    return $calls;
}

/** @return list<string> the state of each table block of a page, as the browser holds it */
function blocksOfThePage(string $html): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    return array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]);
}

/** One action of the person on one table. */
function onTheTable(string $snapshot, string $method, mixed ...$arguments): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $arguments]]]],
    ], ['X-Livewire' => '1'])->assertOk();
}

/** @return array<string, string> the value of each filter a block keeps */
function filtersOfTheBlock(string $snapshot): array
{
    return json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['data']['filters'][0];
}

/** What a block told the page to write in its address, or null when it said nothing. */
function addressOf(TestResponse $response): ?array
{
    foreach ($response->json('components.0.effects.dispatches') ?? [] as $dispatched) {
        if ($dispatched['name'] === TableBlockComponent::ADDRESS_EVENT) {
            return $dispatched['params']['query'];
        }
    }

    return null;
}

/** The options a select hands its script, in some HTML, as value => label. */
function optionsDrawn(string $html, string $id): array
{
    $plain = str_replace('\u0022', '"', html_entity_decode($html, ENT_QUOTES));
    preg_match("/id: '".preg_quote($id, '/')."',.*?options: JSON\\.parse\\('(.*?)'\\)/s", $plain, $found);

    return array_column(json_decode($found[1] ?? '[]', true, flags: JSON_THROW_ON_ERROR), 'label', 'value');
}

/** A table with these filters and this config, to ask what it is told. */
function aConfiguredTable(Closure $filters, ?Closure $config = null): Table
{
    return new class($filters, $config) extends Table
    {
        public function __construct(private Closure $declared, private ?Closure $configured) {}

        public function source(): string
        {
            return CustomerSource::class;
        }

        public function columns(ColumnFactory $column): array
        {
            return [];
        }

        public function filters(FieldFactory $field): array
        {
            return ($this->declared)($field);
        }

        public function config(TableConfig $config): TableConfig
        {
            return $this->configured === null ? $config : ($this->configured)($config);
        }
    };
}

// config() of a table

it('has every choice of a table at its default until config() says otherwise', function (): void {
    $config = (new GroupedTable)->config(new TableConfig);
    $default = (new NamedTable)->config(new TableConfig);

    expect([$default->request->resolvedPageSize(), $default->pagination->hasControls(), $default->filters->appliesOnChange()])->toBe([25, true, false])
        ->and([$config->request->resolvedPageSize(), $config->pagination->hasControls(), $config->filters->appliesOnChange()])->toBe([5, true, true])
        // The last word about when the filters apply wins.
        ->and((new TableConfig)->filters->applyOnChange()->applyOnButton()->appliesOnChange())->toBeFalse();
});

it('refuses a choice of a table that makes no sense, naming the table, when a page that places it opens', function (int $size): void {
    $table = aConfiguredTable(fn (): array => [], fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->pageSize($size)));

    expect(fn () => app(TableConfigs::class)->of($table))->toThrow(LogicException::class, 'The table ['.$table::class."] wrote a choice that makes no sense in config(): A page of a table has at least 1 record, and it was given {$size}.");
})->with([0, -3]);

it('refuses a table that still says the size of its page in pageSize(), where a page that places it opens, and asks no API', function (): void {
    config()->set('configured-table', OldSizeTable::class);
    $calls = callsFromHere();

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/configured/any'))->toThrow(LogicException::class, 'The table ['.OldSizeTable::class.'] has pageSize(), which Trama no longer calls. Write the choice in config(TableConfig $config): $config->request->pageSize(...).')
        ->and($calls->getArrayCopy())->toBe([]);
});

it('shows the first page of a table without controls, with no way to another and nothing of a page read from the address or written to it', function (): void {
    $calls = callsFromHere();
    $html = (string) $this->get('/configured/short?page=3&cursor=abc&sort=name')->assertOk()->getContent();

    // The first page of six, sorted as the address says: a sort is not a page.
    expect($calls[0])->toBe(['/customers', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '6']])
        ->and($html)->toContain('Ada Dijkstra')
        ->not->toContain('fi-pagination', 'goToPage', 'goToCursor', 'results');

    $block = blocksOfThePage($html)[0];

    // A page asked for anyway changes nothing.
    $moved = onTheTable($block, 'goToPage', 2);

    expect(json_decode($moved->json('components.0.snapshot'), true)['data']['page'])->toBe(1)
        ->and(addressOf($moved))->toBeNull();

    // A sort writes the sort, and nothing of a page.
    expect(addressOf(onTheTable($block, 'sortBy', 'name')))->toBe(['sort' => 'name', 'dir' => 'desc']);
});

it('draws no "Apply" when the filters apply as they change, and tells the script which filters are selects', function (): void {
    $html = (string) $this->get('/configured/changing')->assertOk()->getContent();
    $plain = str_replace('\u0022', '"', html_entity_decode($html, ENT_QUOTES));

    expect($html)->toContain('class="fi-ta-filters-above-content-ctn trama-ta-filters"', 'for="filter-name"', 'for="filter-blocked"')
        ->not->toContain('trama-ta-filters-apply')
        ->and($plain)->toContain('onChange: true', 'selects: JSON.parse(\'["blocked"]\')')
        // A table that applies on its button says so too.
        ->and(str_replace('\u0022', '"', html_entity_decode((string) $this->get('/configured/two-grouped')->getContent(), ENT_QUOTES)))->toContain('onChange: false');
});

it('applies a change of a filter as one step: the first page, the sort kept, and the address written', function (): void {
    $block = blocksOfThePage((string) $this->get('/configured/changing?page=2&sort=name')->assertOk()->getContent())[0];

    $calls = callsFromHere();
    $response = onTheTable($block, 'applyFilters', ['name' => 'ada', 'blocked' => '']);

    expect($calls->getArrayCopy())->toBe([['/customers', ['name' => 'ada', 'order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '5']]])
        ->and(addressOf($response))->toBe(['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => null, 'filter[name]' => 'ada', 'filter[blocked]' => null]);
});

// config() of a contract

it('has every choice of a contract at the default the old methods had', function (): void {
    $config = app(TramaApiContract::class)->config(new ApiConfig);

    expect([$config->request->resolvedTimeout(), $config->request->resolvedReadRetries(), $config->request->resolvedPageSize(), $config->request->resolvedSortBy(), $config->request->url->resolvedHiddenKeys(), $config->request->url->resolvedFiltersInPath(), $config->model->convertsToSnakeCase(), $config->model->resolvedSortableAs()])
        ->toBe([10, 1, null, null, [], [], true, []]);
});

it('refuses a contract that still writes a choice as a method of its own, where it is built, naming it and where the choice is written now', function (object $contract, string $method, string $now): void {
    app()->bind('acme.contract', fn (): object => $contract);
    $apis = new Apis(app(Instantiator::class), app(Factory::class), app(Translator::class), new Session('a-token', null, new User('1', 'Ana', username: 'acme-ana'), []), aRecording(), CustomerSource::class);

    expect(fn () => $apis->of($contract::class))->toThrow(LogicException::class, 'The API contract ['.$contract::class."] has {$method}(), which Trama no longer calls. Write the choice in config(ApiConfig \$config): {$now}.");
})->with([
    'timeoutInSeconds()' => [new class(new Environment) extends TramaApiContract
    {
        public function timeoutInSeconds(): int
        {
            return 30;
        }
    }, 'timeoutInSeconds', '$config->request->timeout(...)'],
    'readRetries()' => [new class(new Environment) extends TramaApiContract
    {
        public function readRetries(): int
        {
            return 0;
        }
    }, 'readRetries', '$config->request->readRetries(...)'],
    'hiddenQueryNames()' => [new class(new Environment) extends TramaApiContract
    {
        /** @return list<string> */
        public function hiddenQueryNames(): array
        {
            return ['api_key'];
        }
    }, 'hiddenQueryNames', '$config->request->url->hideKeys(...)'],
]);

it('refuses a choice of a contract that makes no sense, naming the contract, where it is built', function (Closure $choice, string $says): void {
    $contract = new class(new Environment, $choice) extends TramaApiContract
    {
        public function __construct(Environment $environment, private Closure $choice)
        {
            parent::__construct($environment);
        }

        public function config(ApiConfig $config): ApiConfig
        {
            ($this->choice)($config);

            return $config;
        }
    };

    expect(fn () => (new ApiConfigs)->of($contract))->toThrow(LogicException::class, 'The API contract ['.$contract::class."] wrote a choice that makes no sense in config(): {$says}");
})->with([
    'a timeout of nothing' => [fn (ApiConfig $config) => $config->request->timeout(0), 'A call to an API waits at least 1 second, and it was given 0.'],
    'fewer than no retries' => [fn (ApiConfig $config) => $config->request->readRetries(-1), 'A read is tried again 0 times or more, and it was given -1.'],
    'a page of nothing' => [fn (ApiConfig $config) => $config->request->pageSize(0), 'A page asked of an API has at least 1 record, and it was given 0.'],
    'an order by nothing' => [fn (ApiConfig $config) => $config->request->sortBy(' '), 'The field a list is sorted by has at least one character, and it was given an empty one.'],
    'an empty key to hide' => [fn (ApiConfig $config) => $config->request->url->hideKeys('api_key', ' '), 'A key of a query to hide has at least one character, and it was given an empty one.'],
    'an empty filter in the address' => [fn (ApiConfig $config) => $config->request->url->filtersInPath(''), 'A filter that goes in the address has a name of at least one character, and it was given an empty one.'],
    'a sort name of nothing' => [fn (ApiConfig $config) => $config->model->sortableAs(['pushedAt' => '']), 'A field and the name the API sorts it by each have at least one character: sortableAs([\'pushedAt\' => \'pushed\']).'],
]);

// A select with options from a source

it('reads the options of a select from its source once, with the first one chosen, and asks the list with it', function (): void {
    $calls = callsFromHere();
    $html = (string) $this->get('/configured/grouped')->assertOk()->getContent();

    expect($calls->getArrayCopy())->toBe([
        ['/groups', []],
        ['/customers', ['group' => '1', 'page' => '1', 'page_size' => '5']],
    ])
        ->and(optionsDrawn($html, 'filter-group'))->toBe(['' => 'Any', '1' => 'Retail', '2' => 'Wholesale', '3' => 'Workshop'])
        ->and(filtersOfTheBlock(blocksOfThePage($html)[0]))->toBe(['group' => '1', 'name' => ''])
        ->and($html)->toContain("selectedLabel: 'Retail'", 'Showing 1 to 5 of 16 results', 'trama-ta-filters-clear')
        // It searches inside its own list.
        ->and(str_replace('\u0022', '"', html_entity_decode($html, ENT_QUOTES)))->toContain('searchable: true')
        // The whole list came: nothing is said under it.
        ->not->toContain('data-trama-tooltip');
});

it('follows every rule of selected() with the first option: written only when applied, cleared to a blank that is written, and an option that is not there ignored', function (): void {
    $block = blocksOfThePage((string) $this->get('/configured/grouped')->getContent())[0];

    // Applied with nothing changed: written.
    expect(addressOf(onTheTable($block, 'applyFilters', ['group' => '1', 'name' => ''])))->toMatchArray(['filter[group]' => '1']);

    // Cleared: the blank of a select with an option that comes chosen is written, present and empty.
    $cleared = onTheTable($block, 'clearFilters');

    expect(addressOf($cleared))->toMatchArray(['filter[group]' => '', 'filter[name]' => null])
        ->and(filtersOfTheBlock($cleared->json('components.0.snapshot')))->toBe(['group' => '', 'name' => '']);

    // Reloaded after "Clear", it stays cleared. Another group of the address is taken. One that is not an option is not.
    $calls = callsFromHere();

    expect(filtersOfTheBlock(blocksOfThePage((string) $this->get('/configured/grouped?filter[group]=')->getContent())[0]))->toBe(['group' => '', 'name' => ''])
        ->and(filtersOfTheBlock(blocksOfThePage((string) $this->get('/configured/grouped?filter[group]=2')->getContent())[0]))->toBe(['group' => '2', 'name' => ''])
        ->and(filtersOfTheBlock(blocksOfThePage((string) $this->get('/configured/grouped?filter[group]=99')->getContent())[0]))->toBe(['group' => '1', 'name' => ''])
        ->and(array_column($calls->getArrayCopy(), 1))->toContain(['page' => '1', 'page_size' => '5'], ['group' => '2', 'page' => '1', 'page_size' => '5']);
});

it('makes one call for the options of two tables of one page that ask the same source the same thing', function (): void {
    $calls = callsFromHere();
    $html = (string) $this->get('/configured/two-grouped')->assertOk()->getContent();

    expect(array_values(array_filter($calls->getArrayCopy(), static fn (array $call): bool => $call[0] === '/groups')))->toHaveCount(1)
        ->and(optionsDrawn($html, 'filter-group'))->toHaveCount(4)
        ->and(optionsDrawn($html, 'same_groups_filter-group'))->toBe(['' => 'Any', '1' => 'Retail', '2' => 'Wholesale', '3' => 'Workshop'])
        // Nothing is kept for the next request: it asks again.
        ->and($this->get('/configured/two-grouped')->assertOk())->toBeInstanceOf(TestResponse::class)
        ->and(array_values(array_filter($calls->getArrayCopy(), static fn (array $call): bool => $call[0] === '/groups')))->toHaveCount(2);
});

it('asks the source again on an update of the block, to check the value, and both calls are in the record of the update', function (): void {
    $block = blocksOfThePage((string) $this->get('/configured/grouped')->getContent())[0];

    $calls = callsFromHere();
    config()->set('footers', []);

    $response = onTheTable($block, 'applyFilters', ['group' => '3', 'name' => PLANTED_IN_A_CHOICE]);

    /** @var list<RequestRecord> $records */
    $records = config('footers');
    $record = end($records);

    // One change of a select: two calls, the options and the list.
    expect(array_column($calls->getArrayCopy(), 0))->toBe(['/groups', '/customers'])
        ->and(array_map(static fn ($call): string => $call->path, $record->apiCalls))->toBe(['/groups', '/customers'])
        // What the person chose is of a method of Trama, and is not shown.
        ->and($record->asked)->toEqual(new TramaMethodCall('applyFilters', ['[not shown]']))
        // The query of the call is shown whole, as for any source: the contract hides no name here.
        ->and($record->apiCalls[1]->query)->toContain('name='.PLANTED_IN_A_CHOICE)
        ->and(filtersOfTheBlock($response->json('components.0.snapshot')))->toBe(['group' => '3', 'name' => PLANTED_IN_A_CHOICE]);

    // An option the source does not answer is the blank, as any value that is not an option.
    expect(filtersOfTheBlock(onTheTable($block, 'applyFilters', ['group' => '99', 'name' => ''])->json('components.0.snapshot')))->toBe(['group' => '', 'name' => '']);
});

it('asks for the options with the page size of the source, or with none from a source with no API, and checks selected() against what came', function (): void {
    config()->set('configured-table', ChoicesTable::class);
    config()->set('hand-source-sizes', []);
    $calls = callsFromHere();

    $html = (string) $this->get('/configured/any')->assertOk()->getContent();

    expect($calls[0])->toBe(['/customers', ['page' => '1', 'page_size' => '7']])
        ->and(config('hand-source-sizes'))->toBe([null])
        ->and(optionsDrawn($html, 'filter-region'))->toBe(['' => 'Any', 'north' => 'North', 'south' => 'South'])
        ->and(filtersOfTheBlock(blocksOfThePage($html)[0]))->toBe(['person' => '', 'region' => 'south'])
        // Seven of 64: the select says it shows the first ones.
        ->and($html)->toContain('data-trama-tooltip="Shows the first 7."', '-hint" class="fi-sr-only">Shows the first 7.</span>');

    // An option written with selected() that the source does not answer: nothing comes chosen.
    config()->set('configured-table', NamedTable::class);
    Http::fake(['*/customers*' => Http::response(['items' => [['id' => '2', 'name' => 'Grace Hopper', 'email' => 'g@example.com', 'blocked' => false, 'billing_address' => ['zip_code' => '1', 'street' => 'S', 'city' => 'C'], 'group' => null, 'created_at' => '2026-01-01T09:00:00Z']], '_meta' => ['pagination' => ['total' => 1, 'page' => 1, 'page_size' => 100, 'total_pages' => 1]]])]);

    expect(filtersOfTheBlock(blocksOfThePage((string) $this->get('/configured/any')->getContent())[0]))->toBe(['name' => '']);
});

it('leaves a select whose source failed with no option and a line that says so, and draws the page and the table', function (): void {
    config()->set('configured-table', GroupedTable::class);
    Http::fake([
        '*/groups*' => Http::response(['title' => 'Something broke'], 500),
        '*/customers*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 5, 'total_pages' => 0]]]),
    ]);

    $html = (string) $this->get('/configured/grouped')->assertOk()->getContent();

    expect($html)->toContain('data-trama-tooltip="The list could not be read."', 'Customers', 'fi-ta-empty-state')
        ->and(optionsDrawn($html, 'filter-group'))->toBe(['' => 'Any'])
        // With nothing to choose, nothing comes chosen.
        ->and(filtersOfTheBlock(blocksOfThePage($html)[0]))->toBe(['group' => '', 'name' => '']);
});

it('sends the person to sign in when the API refuses the token while the options are read', function (): void {
    Http::fake(['*/groups*' => Http::response(['title' => 'Unauthenticated'], 401)]);

    $this->get('/configured/grouped')->assertRedirect();
    $this->get('/configured/grouped')->assertRedirect('/configured/login?redirectTo=%2Fconfigured%2Fgrouped');
});

it('refuses a select of a filter with two lists or with none, or with two options that come chosen, naming the table and the field', function (Closure $filters, string $says): void {
    $table = aConfiguredTable($filters);

    expect(fn () => app(TableFilters::class)->of($table))->toThrow(LogicException::class, str_replace('{table}', $table::class, $says));
})->with([
    'both lists' => [
        fn (FieldFactory $field): array => [$field->select('group')->options(['1' => 'Retail'])->optionsFrom(GroupSource::class, value: 'id', label: 'label')],
        'The table [{table}] lists the select [group] in filters() with both options() and optionsFrom(). A select has one list: written with options(), or answered by a source with optionsFrom().',
    ],
    'no list' => [
        fn (FieldFactory $field): array => [$field->select('group')],
        'The table [{table}] lists the select [group] in filters() with neither options() nor optionsFrom(). A select has one list: written with options(), or answered by a source with optionsFrom().',
    ],
    'two options that come chosen' => [
        fn (FieldFactory $field): array => [$field->select('group')->optionsFrom(GroupSource::class, value: 'id', label: 'label')->selected('1')->selectedFirst()],
        'The table [{table}] says both selected() and selectedFirst() in the filter [group]. One option comes selected, at most.',
    ],
]);

it('says which record has no property a select names', function (): void {
    config()->set('configured-table', MissingPropertyTable::class);
    $this->withoutExceptionHandling();

    try {
        $this->get('/configured/any');
    } catch (Throwable $thrown) {
        // The page draws its block in its view: the fault comes wrapped in the error of the view.
        while ($thrown->getPrevious() !== null && ! $thrown instanceof LogicException) {
            $thrown = $thrown->getPrevious();
        }
    }

    expect($thrown ?? null)->toBeInstanceOf(LogicException::class)
        ->and(($thrown ?? null)?->getMessage())->toBe('A select takes its options from [Trama\\Tests\\Fixtures\\Configured\\HandGroupSource], and a record of it, a [Trama\\Tests\\Fixtures\\Data\\Group], has no [code] that is a text, a number or a reference.');
});

it('gives a select written in the code a search inside its list, and nothing else changes', function (): void {
    $html = str_replace('\u0022', '"', html_entity_decode((string) $this->get('/configured/changing')->getContent(), ENT_QUOTES));

    expect($html)->toContain("id: 'filter-blocked'", 'searchable: true', 'Search the options', 'No option matches')
        ->and(ChangingTable::class)->toBeString();
});
