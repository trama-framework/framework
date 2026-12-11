<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Record\RequestRecord;
use Trama\Record\TramaMethodCall;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableFilters;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Filters\BlockedFirstTable;
use Trama\Tests\Fixtures\Filters\FilteredPanel;
use Trama\Tests\Fixtures\Filters\SearchField;
use Trama\Tests\Fixtures\Filters\SwitchedTable;
use Trama\Tests\Fixtures\Filters\ToggleField;
use Trama\Tests\Fixtures\Filters\WholeListTable;
use Trama\Tests\Fixtures\Pages\TablesPanel;

/*
 * The filters of a table: a row of fields above it, applied together on a
 * button, kept in the address of the page, and a select whose option may
 * come selected. Against the demo API that runs next to the tests: 64
 * customers, 7 of them blocked, 4 with "ada" in their name.
 */

const PLANTED_IN_A_FILTER = 'planted-in-a-filter-c8a1';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(FilteredPanel::routes());

    test()->post('/filtered/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * The query of every call to a list of the API from here on.
 *
 * @return ArrayObject<int, array<string, mixed>>
 */
function listsAskedFromHere(): ArrayObject
{
    /** @var ArrayObject<int, array<string, mixed>> $asked */
    $asked = new ArrayObject;

    Event::listen(function (RequestSending $event) use ($asked): void {
        if (parse_url($event->request->url(), PHP_URL_PATH) === '/customers') {
            parse_str((string) parse_url($event->request->url(), PHP_URL_QUERY), $query);

            $asked[] = $query;
        }
    });

    return $asked;
}

/** @return list<string> the state of each table block of a page, as the browser holds it */
function filteredBlocksOf(string $html): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    return array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]);
}

/**
 * The value of each filter a block keeps, by its name.
 *
 * @return array<string, string>
 */
function filtersKeptIn(string $snapshot): array
{
    return json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['data']['filters'][0];
}

/** What a block keeps of its page and its sort. */
function placeKeptIn(string $snapshot): array
{
    $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['data'];

    return [$state['page'], $state['sortedBy'], $state['sortedDescending']];
}

/** One action of the person on one table: a call to a method of its block. */
function askTheTable(string $snapshot, string $method, mixed ...$arguments): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $arguments]]]],
    ], ['X-Livewire' => '1'])->assertOk();
}

/**
 * What a block told the page, by the name of an event, or null when it said nothing.
 *
 * @return ?array<string, mixed>
 */
function toldThePage(TestResponse $response, string $event): ?array
{
    foreach ($response->json('components.0.effects.dispatches') ?? [] as $dispatched) {
        if ($dispatched['name'] === $event) {
            return $dispatched['params'];
        }
    }

    return null;
}

/** Whether the row of filters of some HTML has its "Clear". */
function hasClear(string $html): bool
{
    return str_contains($html, 'trama-ta-filters-clear');
}

/**
 * The values the row of filters of some HTML starts its fields with.
 *
 * @return array<string, string>
 */
function fieldsShow(string $html): array
{
    preg_match('/values: JSON\.parse\(\'(.*?)\'\), method:/', html_entity_decode($html, ENT_QUOTES), $found);

    // Written for a script: each character that is not plain is a \uXXXX.
    return json_decode((string) json_decode('"'.($found[1] ?? '{}').'"'), true, flags: JSON_THROW_ON_ERROR);
}

/** Some HTML with what it hands to a script written plainly: a quote as a quote. */
function asAScriptReadsIt(string $html): string
{
    return str_replace('\\u0022', '"', html_entity_decode($html, ENT_QUOTES));
}

/** A table that declares these filters, to ask what it is told. */
function aTableWith(Closure $filters): Table
{
    return new class($filters) extends Table
    {
        public function __construct(private Closure $declared) {}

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
    };
}

// Which fields

it('has no filters unless the table declares them, and takes a text, a select, and a class of a project that extends one', function (): void {
    $filters = app(TableFilters::class);

    expect($filters->of(aTableWith(fn (): array => [])))->toBe([])
        ->and(array_map(static fn ($filter): string => $filter->name, $filters->of(aTableWith(fn (FieldFactory $field): array => [
            $field->text('name'),
            $field->select('blocked')->options(['true' => 'Blocked'])->selected('true'),
            new SearchField('email'),
        ]))))->toBe(['name', 'blocked', 'email']);

    // A table with none draws no row.
    Route::middleware('web')->group(TablesPanel::routes());
    Route::getRoutes()->refreshNameLookups();
    test()->post('/tables/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    expect((string) $this->get('/tables/customers')->assertOk()->getContent())->not->toContain('trama-ta-filters');
});

it('refuses what is not a filter, naming the table and the field', function (Closure $filters, string $says): void {
    $table = aTableWith($filters);

    expect(fn () => app(TableFilters::class)->of($table))->toThrow(LogicException::class, str_replace('{table}', $table::class, $says));
})->with([
    'a field that is neither a text nor a select' => [
        fn (): array => [new ToggleField('blocked')],
        'The table [{table}] lists the field [blocked], a ['.ToggleField::class.'] in filters(). A filter is a text, a select or a radio: a TextField, a SelectField, a RadioField, or a class that extends one of them.',
    ],
    'something that is not a field' => [
        fn (): array => [(new ColumnFactory)->text('name')],
        'The table [{table}] lists a [Trama\\Screen\\Table\\TextColumn] in filters(). A filter is a text, a select or a radio: a TextField, a SelectField, a RadioField, or a class that extends one of them.',
    ],
    'two filters of the same name' => [
        fn (FieldFactory $field): array => [$field->text('name'), $field->select('name')],
        'The table [{table}] lists two filters named [name] in filters(). Each filter has a name of its own.',
    ],
    'an option that comes selected and is not one of the options' => [
        fn (FieldFactory $field): array => [$field->select('blocked')->options(['true' => 'Blocked'])->selected('maybe')],
        'The table [{table}] says [maybe] comes selected in the filter [blocked], and that is not one of its options.',
    ],
]);

it('refuses a table with a wrong filter when a page that places it opens, before any block is drawn, and when its block is updated', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/switched')->assertOk()->getContent())[0];

    config()->set('wrong-filter', true);

    $asked = listsAskedFromHere();

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/filtered/switched'))->toThrow(LogicException::class, 'The table ['.SwitchedTable::class.'] lists the field [blocked], a ['.ToggleField::class.'] in filters().')
        // Nothing was drawn: the API was not asked.
        ->and($asked->getArrayCopy())->toBe([])
        ->and(fn () => askTheTable($block, 'goToPage', 2))->toThrow(LogicException::class, 'The table ['.SwitchedTable::class.'] lists the field [blocked]');
});

// Drawn and applied

it('draws the filters in a row above the table, each field with its label, a select with "Any" at the top, then "Apply"', function (): void {
    $html = (string) $this->get('/filtered/whole')->assertOk()->getContent();

    expect($html)->toContain('class="fi-ta-filters-above-content-ctn trama-ta-filters"', 'Name has', 'Blocked', 'trama-ta-filters-apply')
        ->and(preg_match('/trama-ta-filters-apply".{0,900}?\sApply\s/s', $html))->toBe(1)
        ->and($html)
        // Bound to the page, not to the server: nothing is asked while a field changes.
        ->toContain('x-model="values[&quot;name&quot;]"', '$tramaPageValue(&quot;blocked&quot;)')
        ->not->toContain('wire:model', '$entangle')
        // An id of its own for each control.
        ->toContain('id="filter-name"', 'for="filter-name"', 'for="filter-blocked"')
        ->and(asAScriptReadsIt($html))->toContain('{"value":"","label":"Any"},{"value":"true","label":"Blocked"},{"value":"false","label":"Active"}')
        ->and(strpos($html, 'class="trama-ta-filters"'))->toBeLessThan(strpos($html, 'class="fi-ta-content-ctn'));
});

it('writes the texts of the filters in the language of the application', function (): void {
    app()->setLocale('pt_BR');

    $html = (string) $this->get('/filtered/blocked?filter[name]=zzzz')->assertOk()->getContent();

    expect($html)->toContain('Aplicar', '>Limpar</', 'Nenhum resultado', 'Nenhum registro corresponde a estes filtros.', '>Limpar filtros</')
        ->and(asAScriptReadsIt($html))->toContain('{"value":"","label":"Qualquer"}');
});

it('asks the API once when the filters are applied, with every filter under its own name, a blank one absent, from the first page and with the sort kept', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/whole?sort=name&dir=desc')->assertOk()->getContent())[0];
    $block = askTheTable($block, 'goToPage', 3)->json('components.0.snapshot');

    expect(placeKeptIn($block))->toBe([3, 'name', true]);

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'applyFilters', ['name' => '  ada  ', 'blocked' => '']);

    expect($asked->getArrayCopy())->toBe([['name' => 'ada', 'order_by' => 'name', 'order_dir' => 'desc', 'page' => '1', 'page_size' => '5']])
        ->and(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => 'ada', 'blocked' => ''])
        ->and(placeKeptIn($response->json('components.0.snapshot')))->toBe([1, 'name', true])
        // One step of the history: the page, the sort and the filters in one address. A blank filter is not written.
        ->and(toldThePage($response, TableBlockComponent::ADDRESS_EVENT))->toBe(['query' => [
            'page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => 'desc', 'filter[name]' => 'ada', 'filter[blocked]' => null,
        ]])
        // The fields of the page follow what the server kept: the text, trimmed.
        ->and(toldThePage($response, TableFilters::EVENT))->toBe(['key' => '', 'values' => ['name' => 'ada', 'blocked' => '']])
        ->and($response->json('components.0.effects.html'))->toContain('Showing 1 to 4 of 4 results', 'trama-ta-filters-clear');
});

it('trims a text and cuts it at 200 characters, typed or read from the address, and takes for a select only one of its options', function (): void {
    $long = str_repeat('a', 250);
    $block = filteredBlocksOf((string) $this->get('/filtered/whole')->assertOk()->getContent())[0];

    $typed = askTheTable($block, 'applyFilters', ['name' => "  {$long}  ", 'blocked' => 'maybe', 'other' => 'x'])->json('components.0.snapshot');

    expect(filtersKeptIn($typed))->toBe(['name' => str_repeat('a', 200), 'blocked' => '']);

    $asked = listsAskedFromHere();
    $opened = filteredBlocksOf((string) $this->get('/filtered/whole?'.http_build_query(['filter' => ['name' => " {$long} ", 'blocked' => 'maybe', 'other' => 'x']]))->assertOk()->getContent())[0];

    expect(filtersKeptIn($opened))->toBe(['name' => str_repeat('a', 200), 'blocked' => ''])
        // Only what the table declared travels, each under its own name.
        ->and($asked[0])->toBe(['name' => str_repeat('a', 200), 'page' => '1', 'page_size' => '5']);
});

it('ignores in the address what is not a value of a declared filter, as if it were not there', function (string $query, array $kept): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/whole?'.$query)->assertOk()->getContent())[0];

    expect(filtersKeptIn($block))->toBe($kept);
})->with([
    'a filter the table does not declare' => ['filter[email]=ada&filter[page]=9', ['name' => '', 'blocked' => '']],
    'an option the select does not have' => ['filter[blocked]=maybe&filter[name]=ada', ['name' => 'ada', 'blocked' => '']],
    'a value that is not a text' => ['filter[name][]=ada&filter[blocked][x]=true', ['name' => '', 'blocked' => '']],
    'filters that are not grouped' => ['filter=ada&name=ada&blocked=true', ['name' => '', 'blocked' => '']],
    'a text of blanks' => ['filter[name]=%20%20&filter[blocked]=false', ['name' => '', 'blocked' => 'false']],
]);

// An option that comes selected: the five moments

it('opens with the option that comes selected: the field shows it, the address has no filter, the API is asked with it, and "Clear" is shown', function (): void {
    $asked = listsAskedFromHere();
    $html = (string) $this->get('/filtered/blocked')->assertOk()->getContent();

    expect(filtersKeptIn(filteredBlocksOf($html)[0]))->toBe(['name' => '', 'blocked' => 'true'])
        ->and($html)->toContain("selectedLabel: 'Blocked'")
        ->and(fieldsShow($html))->toBe(['name' => '', 'blocked' => 'true'])
        ->and($asked->getArrayCopy())->toBe([['blocked' => 'true', 'page' => '1', 'page_size' => '5']])
        ->and($html)->toContain('Showing 1 to 5 of 7 results')
        ->and(hasClear($html))->toBeTrue()
        // Nothing is written in the address by a screen that only opened.
        ->and($html)->not->toContain(TableBlockComponent::ADDRESS_EVENT.'"');
});

it('writes nothing of the filters in the address for a page change or a sort: an option that only came selected stays unwritten', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked')->assertOk()->getContent())[0];

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'goToPage', 2);

    expect(toldThePage($response, TableBlockComponent::ADDRESS_EVENT))->toBe(['query' => ['page' => '2', 'cursor' => null, 'sort' => null, 'dir' => null]])
        // The filter is still asked: it is in the state of the block.
        ->and($asked->getArrayCopy())->toBe([['blocked' => 'true', 'page' => '2', 'page_size' => '5']])
        ->and(toldThePage(askTheTable($block, 'sortBy', 'name'), TableBlockComponent::ADDRESS_EVENT))->toBe(['query' => ['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => null]]);
});

it('writes the option in the address when "Apply" is pressed with nothing changed, and asks the same', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked')->assertOk()->getContent())[0];

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'applyFilters', ['name' => '', 'blocked' => 'true']);

    expect(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => '', 'blocked' => 'true'])
        ->and(toldThePage($response, TableBlockComponent::ADDRESS_EVENT)['query'])->toMatchArray(['filter[name]' => null, 'filter[blocked]' => 'true'])
        ->and($asked->getArrayCopy())->toBe([['blocked' => 'true', 'page' => '1', 'page_size' => '5']])
        ->and(hasClear($response->json('components.0.effects.html')))->toBeTrue();
});

it('writes and asks the other option when it is changed and applied', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked')->assertOk()->getContent())[0];

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'applyFilters', ['name' => '', 'blocked' => 'false']);

    expect(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => '', 'blocked' => 'false'])
        ->and(toldThePage($response, TableBlockComponent::ADDRESS_EVENT)['query'])->toMatchArray(['filter[blocked]' => 'false'])
        ->and($asked->getArrayCopy())->toBe([['blocked' => 'false', 'page' => '1', 'page_size' => '5']])
        ->and($response->json('components.0.effects.html'))->toContain('Showing 1 to 5 of 57 results', 'trama-ta-filters-clear');
});

it('clears to the blank: the blank of a select with an option that comes selected is written, present and empty, and nothing is asked of that filter', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked?filter[name]=ada&page=1')->assertOk()->getContent())[0];

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'clearFilters');

    expect(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => '', 'blocked' => ''])
        // The text is taken out of the address. The blank of the select is written.
        ->and(toldThePage($response, TableBlockComponent::ADDRESS_EVENT)['query'])->toMatchArray(['filter[name]' => null, 'filter[blocked]' => ''])
        ->and(toldThePage($response, TableFilters::EVENT))->toBe(['key' => '', 'values' => ['name' => '', 'blocked' => '']])
        ->and($asked->getArrayCopy())->toBe([['page' => '1', 'page_size' => '5']])
        ->and($response->json('components.0.effects.html'))->toContain('Showing 1 to 5 of 64 results')
        ->and(hasClear($response->json('components.0.effects.html')))->toBeFalse();
});

it('stays cleared when the page is reloaded after "Clear": present and empty in the address is the blank', function (): void {
    $asked = listsAskedFromHere();
    $html = (string) $this->get('/filtered/blocked?filter[blocked]=')->assertOk()->getContent();

    expect(filtersKeptIn(filteredBlocksOf($html)[0]))->toBe(['name' => '', 'blocked' => ''])
        ->and($asked->getArrayCopy())->toBe([['page' => '1', 'page_size' => '5']])
        ->and($html)->toContain('Showing 1 to 5 of 64 results')
        ->and(hasClear($html))->toBeFalse();

    // An option of the address that the select does not have is as if it were not there: the one that comes selected.
    expect(filtersKeptIn(filteredBlocksOf((string) $this->get('/filtered/blocked?filter[blocked]=maybe')->getContent())[0]))->toBe(['name' => '', 'blocked' => 'true']);
});

it('shows what the address says when the person goes back or forward, the filters with the page and the sort', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked')->assertOk()->getContent())[0];

    $asked = listsAskedFromHere();
    $response = askTheTable($block, 'showFromAddress', ['page' => '2', 'cursor' => null, 'sort' => 'name', 'dir' => null, 'filter' => ['blocked' => 'false', 'name' => ' a ', 'email' => 'x']]);

    expect(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => 'a', 'blocked' => 'false'])
        ->and(placeKeptIn($response->json('components.0.snapshot')))->toBe([2, 'name', false])
        ->and($asked[0])->toBe(['name' => 'a', 'blocked' => 'false', 'order_by' => 'name', 'order_dir' => 'asc', 'page' => '2', 'page_size' => '5'])
        // The address is already what it is: nothing is written. The fields follow.
        ->and(toldThePage($response, TableBlockComponent::ADDRESS_EVENT))->toBeNull()
        ->and(toldThePage($response, TableFilters::EVENT))->toBe(['key' => '', 'values' => ['name' => 'a', 'blocked' => 'false']]);

    // Back to an address with no filter: the option that comes selected.
    $back = askTheTable($block, 'showFromAddress', ['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null, 'filter' => []]);

    expect(filtersKeptIn($back->json('components.0.snapshot')))->toBe(['name' => '', 'blocked' => 'true']);
});

// The other tables of a page

it('keeps the filters of the second table of a page under its own prefix, and each table reads only its own', function (): void {
    $asked = listsAskedFromHere();
    $html = (string) $this->get('/filtered/both?filter[name]=ada&blocked_first_filter[blocked]=false&blocked_first_filter[name]=turing')->assertOk()->getContent();
    [$first, $second] = filteredBlocksOf($html);

    expect(filtersKeptIn($first))->toBe(['name' => 'ada', 'blocked' => ''])
        ->and(filtersKeptIn($second))->toBe(['name' => 'turing', 'blocked' => 'false'])
        ->and($asked->getArrayCopy())->toBe([
            ['name' => 'ada', 'page' => '1', 'page_size' => '5'],
            ['name' => 'turing', 'blocked' => 'false', 'page' => '1', 'page_size' => '5'],
        ])
        // The controls of the two rows have ids of their own.
        ->and($html)->toContain('id="filter-name"', 'id="blocked_first_filter-name"');

    $response = askTheTable($second, 'applyFilters', ['name' => '', 'blocked' => 'true']);

    expect(toldThePage($response, TableBlockComponent::ADDRESS_EVENT)['query'])->toBe([
        'blocked_first_page' => null, 'blocked_first_cursor' => null, 'blocked_first_sort' => null, 'blocked_first_dir' => null,
        'blocked_first_filter[name]' => null, 'blocked_first_filter[blocked]' => 'true',
    ])
        ->and(toldThePage($response, TableFilters::EVENT))->toBe(['key' => 'blocked_first_', 'values' => ['name' => '', 'blocked' => 'true']]);
});

// The empty list

it('shows the fixed "no results" message with a button to clear when a list is empty and a filter is not blank', function (): void {
    $html = (string) $this->get('/filtered/whole?filter[name]=nobody-is-called-this')->assertOk()->getContent();

    expect($html)->toContain('No results', 'No record matches these filters.', 'wire:click="clearFilters()"', 'trama-ta-no-results-clear', '>Clear filters</')
        ->not->toContain('No customers yet');
});

it('shows the empty state of the table when a list is empty and every filter is blank, and counts an option that comes selected as a filter', function (): void {
    Http::fake(['*/customers*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 5, 'total_pages' => 0]]])]);

    expect((string) $this->get('/filtered/whole')->assertOk()->getContent())->toContain('No customers yet')->not->toContain('No results', 'trama-ta-no-results-clear')
        // The same empty answer, on a screen that opens with an option selected: there is something to clear.
        ->and((string) $this->get('/filtered/blocked')->assertOk()->getContent())->toContain('No results', 'trama-ta-no-results-clear')
        // And cleared, it is the empty state of the table: the default one here.
        ->and((string) $this->get('/filtered/blocked?filter[blocked]=')->assertOk()->getContent())->toContain('No records found.')->not->toContain('No results');
});

// The debug panel

it('says in the record that the filters were applied or cleared, and never what was typed in them', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/hidden')->assertOk()->getContent())[0];

    config()->set('footers', []);

    $response = askTheTable($block, 'applyFilters', ['name' => PLANTED_IN_A_FILTER]);

    /** @var list<RequestRecord> $records */
    $records = config('footers');
    $record = end($records);

    // The name of the method, and in the place of what was typed, that it is not shown.
    expect($record->asked)->toEqual(new TramaMethodCall('applyFilters', ['[not shown]']))
        ->and($response->getContent())->toContain('Update of HiddenNameTable: applyFilters([not shown])')
        // The contract of this API hides "name" in a query, so the value is nowhere: not in the record, not in the page, not in the session.
        ->and($record->apiCalls[0]->query)->toBe('name=[hidden]&page=1&page_size=25')
        ->and(serialize($record))->not->toContain(PLANTED_IN_A_FILTER)
        ->and(serialize(toldThePage($response, 'trama-plugin-footer')))->toContain('applyFilters')->not->toContain(PLANTED_IN_A_FILTER)
        ->and(serialize(session()->all()))->not->toContain(PLANTED_IN_A_FILTER)
        // It is where it has to be, and only there: the state of the block and the fields of the page.
        ->and(filtersKeptIn($response->json('components.0.snapshot')))->toBe(['name' => PLANTED_IN_A_FILTER]);

    config()->set('footers', []);

    $cleared = askTheTable($response->json('components.0.snapshot'), 'clearFilters');
    $records = config('footers');

    expect(end($records)->asked)->toEqual(new TramaMethodCall('clearFilters', []))
        ->and($cleared->getContent())->toContain('Update of HiddenNameTable: clearFilters()');
});

it('keeps in the state of a block the text of each filter and nothing of a record', function (): void {
    $block = filteredBlocksOf((string) $this->get('/filtered/blocked?filter[name]=ada&filter[blocked]=false')->assertOk()->getContent())[0];

    expect(filtersKeptIn($block))->toBe(['name' => 'ada', 'blocked' => 'false'])
        ->and($block)->not->toContain('Lovelace', 'Lisbon', '@example.com')
        // The filters cannot be set by the browser but through the methods that apply and clear.
        ->and(test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
            'components' => [['snapshot' => $block, 'updates' => ['filters.name' => 'forced'], 'calls' => []]],
        ], ['X-Livewire' => '1'])->status())->toBe(500);

    expect(BlockedFirstTable::class)->toBeString()->and(WholeListTable::class)->toBeString();
});
