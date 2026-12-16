<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\Apis;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Payload;
use Trama\Data\SortDirection;
use Trama\Data\SourceException;
use Trama\Data\Sources;
use Trama\Instantiator;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\Table\TableRenderer;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\SortedTable;
use Trama\Tests\Fixtures\Data\ConfiguredCustomerSource;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Data\Group;

/*
 * What goes in the request and how the model meets the API: the contract
 * fills the configuration, a source changes it for its endpoint, and a table
 * says the size and the first order of its list. Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    config()->set('source-config', null);
    config()->set('source-paths', []);
    config()->set('sorted-table', null);
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The configurable source, with the choices of the function, built for somebody signed in. */
function aConfiguredSource(?Closure $configure = null): ConfiguredCustomerSource
{
    config()->set('source-config', $configure);

    return new ConfiguredCustomerSource(new Apis(app(Instantiator::class), app(Factory::class), app(Translator::class), DemoApi::signIn(DemoApi::EVERYTHING), aRecording(), ConfiguredCustomerSource::class));
}

/** The query of the one call the demo API received, from a fake that answers an empty list. */
function theQuerySent(Closure $ask): array
{
    Http::fake(['*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 10, 'total_pages' => 0]]])]);

    $ask();

    $sent = Http::recorded()->map(static fn (array $pair): Request => $pair[0])->all();

    parse_str((string) parse_url((string) end($sent)?->url(), PHP_URL_QUERY), $query);

    return $query;
}

// The choices of a source

it('lets a source change the configuration its contract filled, and leaves the one of every other source as the contract wrote it', function (): void {
    $changed = aConfiguredSource(function (ApiConfig $config): ApiConfig {
        $config->request->pageSize(3);

        return $config;
    });
    $other = new CustomerSource(apis());

    expect(theQuerySent(fn () => $changed->list(new DataContext(null), new Criteria)))->toBe(['page' => '1', 'page_size' => '3'])
        ->and(theQuerySent(fn () => $other->list(new DataContext(null), new Criteria)))->toBe(['page' => '1']);
});

it('sends no size when nobody says one, the size of the source when the list says none, and the size of the list over both', function (?int $source, ?int $list, ?string $sent): void {
    $configured = aConfiguredSource(fn (ApiConfig $config): ApiConfig => $source === null ? $config : tap($config, fn () => $config->request->pageSize($source)));

    expect(theQuerySent(fn () => $configured->list(new DataContext(null), new Criteria(pageSize: $list)))['page_size'] ?? null)->toBe($sent);
})->with([
    'nobody' => [null, null, null],
    'the source' => [7, null, '7'],
    'the list, over the source' => [7, 500, '500'],
    'the list, larger than any API answers, as it is given' => [null, 5000, '5000'],
]);

it('starts a list in the order of its source when the list says none, and in its own order otherwise', function (): void {
    $sorted = aConfiguredSource(fn (ApiConfig $config): ApiConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));

    expect(theQuerySent(fn () => $sorted->list(new DataContext(null), new Criteria)))->toMatchArray(['order_by' => 'created_at', 'order_dir' => 'desc'])
        ->and(theQuerySent(fn () => $sorted->list(new DataContext(null), new Criteria(orderBy: 'name'))))->toMatchArray(['order_by' => 'name', 'order_dir' => 'asc']);
});

it('sorts by the name sortableAs() gives a field, and converts any other field as any name is', function (): void {
    $translated = aConfiguredSource(function (ApiConfig $config): ApiConfig {
        $config->model->sortableAs(['createdAt' => 'created']);
        $config->request->sortBy('createdAt', SortDirection::Descending);

        return $config;
    });

    expect(theQuerySent(fn () => $translated->list(new DataContext(null), new Criteria)))->toMatchArray(['order_by' => 'created', 'order_dir' => 'desc'])
        ->and(theQuerySent(fn () => $translated->list(new DataContext(null), new Criteria(orderBy: 'createdAt'))))->toMatchArray(['order_by' => 'created'])
        ->and(theQuerySent(fn () => $translated->list(new DataContext(null), new Criteria(orderBy: 'billingAddress.city'))))->toMatchArray(['order_by' => 'billing_address.city']);
});

it('leaves every name alone with withoutSnakeCase(), and still translates a sort sortableAs() names', function (): void {
    $plain = aConfiguredSource(function (ApiConfig $config): ApiConfig {
        $config->model->withoutSnakeCase()->sortableAs(['createdAt' => 'created']);

        return $config;
    });

    expect(theQuerySent(fn () => $plain->list(new DataContext(null), new Criteria(filters: ['zipCode' => '1'], orderBy: 'createdAt'))))->toMatchArray(['zipCode' => '1', 'order_by' => 'created']);
});

it('keeps a filter named in filtersInPath() out of the query, and hands it to path() in the criteria of the list, and null to find()', function (): void {
    $source = aConfiguredSource(fn (ApiConfig $config): ApiConfig => tap($config, fn () => $config->request->url->filtersInPath('owner', 'notDeclaredByAnyTable')));

    // One record, from the demo API: path() receives no criteria.
    expect($source->find(new DataContext(null), '1', new Criteria)->name)->toBe('Ada Lovelace')
        ->and(config('source-paths'))->toBe([null]);

    expect(theQuerySent(fn () => $source->list(new DataContext(null), new Criteria(filters: ['owner' => 'acme', 'name' => 'Ada']))))->toBe(['name' => 'Ada', 'page' => '1']);

    $paths = config('source-paths');

    expect($paths[1])->toBeInstanceOf(Criteria::class)
        ->and($paths[1]->filter('owner'))->toBe('acme');
});

it('refuses, before any call, a path built with an empty piece, naming the source, the operation and the path', function (string $path, Closure $ask, string $operation, string $built): void {
    config()->set('source-path', $path);
    $source = aConfiguredSource();
    Http::fake();

    expect(fn () => $ask($source))->toThrow(SourceException::class, ConfiguredCustomerSource::class." built the path [{$built}] for {$operation}(), and a value used to build it was empty: the path has an empty segment, or ends where a value was expected. Nothing was asked of the API.")
        ->and(Http::recorded()->all())->toBe([]);
})->with([
    'an empty segment' => ['/users//events', fn ($source) => $source->list(new DataContext(null), new Criteria), 'list', '/users//events'],
    'an end where a value was expected' => ['/owners/', fn ($source) => $source->list(new DataContext(null), new Criteria), 'list', '/owners/'],
    'an empty id to find' => ['/customers', fn ($source) => $source->find(new DataContext(null), '', new Criteria), 'find', '/customers/'],
    'an empty segment, to find' => ['/owners//customers', fn ($source) => $source->find(new DataContext(null), '1', new Criteria), 'find', '/owners//customers/1'],
]);

it('refuses, before any call, a list whose filter that goes in the path is empty', function (mixed $owner): void {
    $source = aConfiguredSource(fn (ApiConfig $config): ApiConfig => tap($config, fn () => $config->request->url->filtersInPath('owner')));
    Http::fake();

    expect(fn () => $source->list(new DataContext(null), new Criteria(filters: ['owner' => $owner])))
        ->toThrow(SourceException::class, ConfiguredCustomerSource::class.' puts the filter [owner] in its path, and its value was empty when list() built [/customers]. Nothing was asked of the API.')
        ->and(Http::recorded()->all())->toBe([]);
})->with([
    'an empty text' => [''],
    'null' => [null],
]);

it('answers the value of a filter, or null when it is blank', function (array $filters, string|int|bool|null $value): void {
    expect((new Criteria(filters: $filters))->filter('owner'))->toBe($value);
})->with([
    'a text' => [['owner' => 'acme'], 'acme'],
    'a number' => [['owner' => 7], 7],
    'a yes or no' => [['owner' => false], false],
    'an empty text' => [['owner' => ''], null],
    'null' => [['owner' => null], null],
    'not given' => [[], null],
]);

it('refuses a source that still writes autoConvertToSnakeCase(), where it is built, with where the choice is written now', function (): void {
    $old = new class(apis()) extends ApiSource
    {
        protected function path(DataContext $context, ?Criteria $criteria): ?string
        {
            return '/customers';
        }

        protected function autoConvertToSnakeCase(): bool
        {
            return false;
        }

        protected function toModel(Payload $payload): Group
        {
            return new Group($payload->string('id'), $payload->string('name'), $payload->meta());
        }
    };

    expect(fn () => app(Sources::class)->of($old::class, DemoApi::signIn(DemoApi::EVERYTHING), aRecording()))
        ->toThrow(LogicException::class, 'The source ['.$old::class.'] has autoConvertToSnakeCase(), which Trama no longer calls. Write the choice in config(ApiConfig $config): $config->model->withoutSnakeCase(), when the API uses the names of the model.');
});

it('refuses a choice of a source that makes no sense, naming the source, before it asks anything', function (): void {
    $source = aConfiguredSource(fn (ApiConfig $config): ApiConfig => tap($config, fn () => $config->request->pageSize(0)));
    Http::fake();

    expect(fn () => $source->list(new DataContext(null), new Criteria))->toThrow(LogicException::class, 'The source ['.ConfiguredCustomerSource::class.'] wrote a choice that makes no sense in config(): A page asked of an API has at least 1 record, and it was given 0.');

    Http::assertNothingSent();
});

// The size and the first order of a table

it('has the size of a page of a table at 25 and no first order until config() says otherwise', function (): void {
    $config = new TableConfig;

    expect([$config->request->resolvedPageSize(), $config->request->resolvedSortBy()])->toBe([25, null]);
});

it('starts a table in its own order over the one of its source, and in the order the person chooses over both, each under the name sortableAs() gives', function (): void {
    config()->set('configured-table', SortedTable::class);
    config()->set('source-config', function (ApiConfig $config): ApiConfig {
        $config->request->sortBy('name', SortDirection::Descending);
        $config->model->sortableAs(['createdAt' => 'created']);

        return $config;
    });
    $calls = callsFromHere();

    // The source alone.
    $this->get('/configured/any')->assertOk();

    // The table over the source.
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->pageSize(4)->sortBy('createdAt', SortDirection::Descending)));
    $html = (string) $this->get('/configured/any')->assertOk()->getContent();

    // The person over both, on a column.
    onTheTable(blocksOfThePage($html)[0], 'sortBy', 'name');

    expect(array_map(static fn (array $call): array => array_intersect_key($call[1], ['order_by' => 0, 'order_dir' => 0, 'page_size' => 0]), $calls->getArrayCopy()))->toBe([
        ['order_by' => 'name', 'order_dir' => 'desc', 'page_size' => '25'],
        ['order_by' => 'created', 'order_dir' => 'desc', 'page_size' => '4'],
        ['order_by' => 'name', 'order_dir' => 'asc', 'page_size' => '4'],
    ]);
});

// The arrow of the order a list starts in

/** The column each header says the list is sorted by, as label => ascending, descending or none, for the sortable ones. */
function arrowsOf(string $html): array
{
    preg_match_all('#<th scope="col"\s+aria-sort="([a-z]+)"[^>]*>\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?<button[^>]*>([^<]+?) <#', $html, $found, PREG_SET_ORDER);

    return array_column(array_map(static fn (array $match): array => [$match[2], $match[1]], $found), 1, 0);
}

it('shows the arrow of the order a table starts in, and clicks on its column turn it the other way and back, the address clean while it is the starting one', function (): void {
    config()->set('configured-table', SortedTable::class);
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));
    $calls = callsFromHere();

    $html = (string) $this->get('/configured/any')->assertOk()->getContent();

    expect(arrowsOf($html))->toBe(['Name' => 'none', 'Created at' => 'descending']);

    // The other way: in the address.
    $turned = onTheTable(blocksOfThePage($html)[0], 'sortBy', 'createdAt');

    expect(arrowsOf((string) $turned->json('components.0.effects.html'))['Created at'])->toBe('ascending')
        ->and(addressOf($turned))->toMatchArray(['sort' => 'createdAt', 'dir' => null]);

    // And back: the order it starts in, the address clean.
    $back = onTheTable((string) $turned->json('components.0.snapshot'), 'sortBy', 'createdAt');

    expect(arrowsOf((string) $back->json('components.0.effects.html'))['Created at'])->toBe('descending')
        ->and(addressOf($back))->toMatchArray(['sort' => null, 'dir' => null])
        ->and(array_map(static fn (array $call): ?string => ($call[1]['order_by'] ?? null).' '.($call[1]['order_dir'] ?? null), $calls->getArrayCopy()))
        ->toBe(['created_at desc', 'created_at asc', 'created_at desc']);
});

it('brings the list back to the order it starts in, with its arrow, when the person takes a sort off another column', function (): void {
    config()->set('configured-table', SortedTable::class);
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));

    $html = (string) $this->get('/configured/any')->assertOk()->getContent();
    $snapshot = blocksOfThePage($html)[0];

    $arrows = [];

    foreach ([1, 2, 3] as $click) {
        $answer = onTheTable($snapshot, 'sortBy', 'name');
        $snapshot = (string) $answer->json('components.0.snapshot');
        $arrows[] = [arrowsOf((string) $answer->json('components.0.effects.html'))['Name'], arrowsOf((string) $answer->json('components.0.effects.html'))['Created at'], addressOf($answer)['sort'] ?? null];
    }

    expect($arrows)->toBe([
        ['ascending', 'none', 'name'],
        ['descending', 'none', 'name'],
        // Taken off: the order the list starts in, never one the screen does not show.
        ['none', 'descending', null],
    ]);
});

it('shows the arrow of the order of the source when the table says none', function (): void {
    config()->set('configured-table', SortedTable::class);
    config()->set('source-config', fn (ApiConfig $config): ApiConfig => tap($config, fn () => $config->request->sortBy('name', SortDirection::Ascending)));

    expect(arrowsOf((string) $this->get('/configured/any')->assertOk()->getContent()))->toBe(['Name' => 'ascending', 'Created at' => 'none']);
});

it('draws the arrow of the order a table starts in in its skeleton, as it will be', function (): void {
    config()->set('sorted-table', fn (TableConfig $config): TableConfig => tap($config, fn () => $config->request->sortBy('createdAt', SortDirection::Descending)));

    $skeleton = app(TableRenderer::class)->skeleton((new SortedTable)->columns(new ColumnFactory), 2, [], true, 'Loading', sortedBy: 'createdAt', sortDirection: SortDirection::Descending)->render();

    expect($skeleton)->toMatch('#<th scope="col" class="fi-ta-header-cell">\s*<span class="fi-ta-header-cell-sort-btn">Name#')
        ->toMatch('#<th scope="col" class="fi-ta-header-cell fi-ta-header-cell-sorted">\s*<span class="fi-ta-header-cell-sort-btn">Created at#');
});
