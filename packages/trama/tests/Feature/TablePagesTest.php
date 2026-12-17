<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\CursorPagination;
use Trama\Data\Pagination;
use Trama\Data\SortDirection;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\Table\TableRenderer;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;
use Trama\Tests\Fixtures\Pages\TablesPanel;
use Trama\Tests\Fixtures\Plugins\DebugShopPanel;

/*
 * A table block asks its source for each page and each sort, draws the
 * pagination the source answered, and keeps its page and its sort in the
 * address of the page. Against the demo API that runs next to the tests: its
 * customers are in numbered pages, its events are paginated by cursor.
 */

beforeEach(function (): void {
    config()->set('app.debug', false);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(TablesPanel::routes());

    test()->post('/tables/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * Every call to the API from here on: its path and its query.
 *
 * @return ArrayObject<int, array{string, array<string, string>}>
 */
function apiCallsFromHere(): ArrayObject
{
    /** @var ArrayObject<int, array{string, array<string, string>}> $calls */
    $calls = new ArrayObject;

    Event::listen(function (RequestSending $event) use ($calls): void {
        parse_str((string) parse_url($event->request->url(), PHP_URL_QUERY), $query);

        $calls[] = [(string) parse_url($event->request->url(), PHP_URL_PATH), $query];
    });

    return $calls;
}

/**
 * The state of each table block of a page, as the browser holds it.
 *
 * @return list<string>
 */
function tableBlocksOf(string $html): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    // The place of a page opened over this one is on every page, and is no table.
    return array_values(array_filter(
        array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]),
        static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'trama-table-block',
    ));
}

/**
 * What a table block keeps between two requests.
 *
 * @return array<string, mixed>
 */
function stateOf(string $snapshot): array
{
    return json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['data'];
}

/** One click on one table: a call to a method of its block, with the state of that block alone. */
function clickOn(string $snapshot, string $method, mixed ...$parameters): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $parameters]]]],
    ], ['X-Livewire' => '1']);
}

/**
 * What a block told the browser to write in the address, or null when it said nothing.
 *
 * @return ?array<string, ?string>
 */
function addressToldBy(TestResponse $response): ?array
{
    foreach ($response->json('components.0.effects.dispatches') ?? [] as $dispatched) {
        if ($dispatched['name'] === TableBlockComponent::ADDRESS_EVENT) {
            return $dispatched['params']['query'];
        }
    }

    return null;
}

/** The cursor a page of a list by cursor offers for its next page. */
function nextCursorIn(string $html): string
{
    preg_match('/rel="next" wire:click="goToCursor\(&quot;([^&]+)&quot;\)"/', $html, $found);

    return $found[1] ?? throw new LogicException('The page offers no next page.');
}

function drawPaginated(Pagination|CursorPagination|null $pagination, int $rows = 3): string
{
    $column = new ColumnFactory;

    return app(TableRenderer::class)->render(
        columns: [$column->text('name')->sortable()],
        rows: array_map(static fn (int $id): array => ['id' => $id, 'name' => "Customer {$id}"], $rows === 0 ? [] : range(1, $rows)),
        sortedBy: null,
        sortDirection: SortDirection::Ascending,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData('No records found.', null),
        pagination: $pagination,
    )->render();
}

// What is drawn, from the type the source answered

it('draws numbers and a total when the source answers numbered pages', function (): void {
    $html = drawPaginated(new Pagination(total: 64, page: 2, pageSize: 25, totalPages: 3), rows: 25);

    expect($html)
        ->toContain('class="fi-pagination"', 'Showing 26 to 50 of 64 results', 'fi-pagination-items')
        ->toContain('wire:click="goToPage(&quot;1&quot;)"', 'wire:click="goToPage(&quot;3&quot;)"', 'aria-label="Go to page 3"')
        ->toContain('aria-current="page"')
        ->not->toContain('goToCursor', 'fi-simple')
        ->and(substr_count($html, 'fi-pagination-item fi-active'))->toBe(1);
});

it('offers no previous page on the first page and no next page on the last', function (): void {
    $first = drawPaginated(new Pagination(total: 64, page: 1, pageSize: 25, totalPages: 3), rows: 25);
    $last = drawPaginated(new Pagination(total: 64, page: 3, pageSize: 25, totalPages: 3), rows: 14);

    expect($first)->not->toContain('rel="prev"')->toContain('rel="next"', 'Showing 1 to 25 of 64 results')
        ->and($last)->not->toContain('rel="next"')->toContain('rel="prev"', 'Showing 51 to 64 of 64 results');
});

it('leaves out the numbers that are far from the current page, and never the first and the last', function (): void {
    $html = drawPaginated(new Pagination(total: 1000, page: 20, pageSize: 25, totalPages: 40), rows: 25);

    preg_match_all('/<span class="fi-pagination-item-label">([^<]+)<\/span>/', $html, $found);

    expect($found[1])->toBe(['1', '2', '...', '18', '19', '20', '21', '22', '...', '39', '40']);
});

it('draws a total and no numbers for a numbered list of one page', function (): void {
    expect(drawPaginated(new Pagination(total: 3, page: 1, pageSize: 25, totalPages: 1)))
        ->toContain('Showing 1 to 3 of 3 results')
        ->not->toContain('fi-pagination-items', 'goToPage');
});

it('draws previous and next, with no numbers and no total, when the source answers cursors', function (): void {
    $html = drawPaginated(new CursorPagination(next: 'after-50', previous: 'before-26', pageSize: 25));

    expect($html)
        ->toContain('fi-pagination fi-simple', 'Previous', 'Next')
        ->toContain('wire:click="goToCursor(&quot;before-26&quot;)"', 'wire:click="goToCursor(&quot;after-50&quot;)"')
        ->not->toContain('fi-pagination-items', 'fi-pagination-overview', 'goToPage', 'Showing');
});

it('draws only the side a cursor exists for', function (): void {
    expect(drawPaginated(new CursorPagination(next: 'after-25')))->toContain('rel="next"')->not->toContain('rel="prev"')
        ->and(drawPaginated(new CursorPagination(next: null, previous: 'before-26')))->toContain('rel="prev"')->not->toContain('rel="next"');
});

it('draws no pagination when the source answered none, or when there is nowhere to go', function (): void {
    expect(drawPaginated(null))->not->toContain('fi-pagination')
        ->and(drawPaginated(new CursorPagination(next: null)))->not->toContain('fi-pagination')
        ->and(drawPaginated(new Pagination(total: 0, page: 1, pageSize: 25, totalPages: 0), rows: 0))->not->toContain('fi-pagination');
});

it('writes a cursor in a call that cannot be broken out of', function (): void {
    $html = drawPaginated(new CursorPagination(next: '"); alert(1); ("<script>'));

    expect($html)->not->toContain('<script>', 'alert(1); ("');
});

it('writes the texts of the pagination in the language of the application', function (): void {
    app()->setLocale('pt_BR');

    expect(drawPaginated(new Pagination(total: 64, page: 2, pageSize: 25, totalPages: 3), rows: 25))
        ->toContain('Exibindo 26 a 50 de 64 resultados', 'Anterior', 'Próxima', 'Ir para página 3');
});

it('draws the customers of the API in numbered pages and its events by cursor', function (): void {
    $customers = (string) $this->get('/tables/customers')->assertOk()->getContent();
    $events = (string) $this->get('/tables/activity')->assertOk()->getContent();

    expect($customers)->toContain('Showing 1 to 25 of 64 results', 'goToPage(&quot;2&quot;)')->not->toContain('goToCursor')
        ->and($events)->toContain('fi-pagination fi-simple', 'goToCursor(')->not->toContain('goToPage', 'Showing');
});

// What the source is asked

it('asks the source for the first page, of the size the table says, in the order of the API', function (): void {
    $calls = apiCallsFromHere();

    $this->get('/tables/customers')->assertOk();
    $this->get('/tables/activity')->assertOk();

    expect($calls->getArrayCopy())->toBe([
        ['/customers', ['page' => '1', 'page_size' => '25']],
        ['/events', ['page' => '1', 'page_size' => '10']],
    ]);
});

it('asks the source for the page that was clicked, and for nothing else', function (): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];
    $calls = apiCallsFromHere();

    $response = clickOn($snapshot, 'goToPage', '2')->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '2', 'page_size' => '25']]])
        ->and($response->json('components.0.effects.html'))->toContain('Showing 26 to 50 of 64 results')
        ->and(stateOf($response->json('components.0.snapshot'))['page'])->toBe(2);
});

it('asks the source for the page a cursor points to, as the cursor came', function (): void {
    $html = (string) $this->get('/tables/activity')->getContent();
    $cursor = nextCursorIn($html);
    $calls = apiCallsFromHere();

    $response = clickOn(tableBlocksOf($html)[0], 'goToCursor', $cursor)->assertOk();

    expect($calls->getArrayCopy())->toBe([['/events', ['cursor' => $cursor, 'page_size' => '10']]])
        ->and($response->json('components.0.effects.html'))->toContain('rel="prev"', 'rel="next"')
        ->and(stateOf($response->json('components.0.snapshot')))->toMatchArray(['cursor' => $cursor, 'page' => 1]);
});

it('asks the API to sort by the column that was clicked, from the first page: ascending, then descending, then in the order of the API again', function (): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers?page=2')->getContent())[0];
    $calls = apiCallsFromHere();

    $once = clickOn($snapshot, 'sortBy', 'name')->assertOk();
    $twice = clickOn($once->json('components.0.snapshot'), 'sortBy', 'name')->assertOk();
    $thrice = clickOn($twice->json('components.0.snapshot'), 'sortBy', 'name')->assertOk();
    $again = clickOn($thrice->json('components.0.snapshot'), 'sortBy', 'name')->assertOk();

    expect($calls->getArrayCopy())->toBe([
        ['/customers', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '25']],
        ['/customers', ['order_by' => 'name', 'order_dir' => 'desc', 'page' => '1', 'page_size' => '25']],
        ['/customers', ['page' => '1', 'page_size' => '25']],
        ['/customers', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '25']],
    ])
        ->and($once->json('components.0.effects.html'))->toContain('aria-sort="ascending"', 'Ada Dijkstra')
        ->and($twice->json('components.0.effects.html'))->toContain('aria-sort="descending"', 'Tim Lovelace')
        ->and(stateOf($twice->json('components.0.snapshot')))->toMatchArray(['sortedBy' => 'name', 'sortedDescending' => true, 'page' => 1])
        // The third click: no column is sorted, and the list is as the API gives it.
        ->and($thrice->json('components.0.effects.html'))->toContain('aria-sort="none"', 'Ada Lovelace')->not->toContain('fi-ta-header-cell-sorted', 'aria-sort="descending"')
        ->and(stateOf($thrice->json('components.0.snapshot')))->toMatchArray(['sortedBy' => null, 'sortedDescending' => false, 'page' => 1])
        // And the sort and the direction leave the address.
        ->and(addressToldBy($twice))->toBe(['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => 'desc'])
        ->and(addressToldBy($thrice))->toBe(['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null])
        ->and(addressToldBy($again))->toBe(['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => null]);
});

it('goes through the three states of a sort with the back button, by what the address says', function (): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];
    $calls = apiCallsFromHere();

    $descending = clickOn($snapshot, 'showFromAddress', ['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => 'desc'])->assertOk();
    $ascending = clickOn($descending->json('components.0.snapshot'), 'showFromAddress', ['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => null])->assertOk();
    $none = clickOn($ascending->json('components.0.snapshot'), 'showFromAddress', ['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null])->assertOk();

    expect($calls->getArrayCopy())->toBe([
        ['/customers', ['order_by' => 'name', 'order_dir' => 'desc', 'page' => '1', 'page_size' => '25']],
        ['/customers', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '25']],
        ['/customers', ['page' => '1', 'page_size' => '25']],
    ])
        ->and(stateOf($none->json('components.0.snapshot')))->toMatchArray(['sortedBy' => null, 'sortedDescending' => false])
        ->and($none->json('components.0.effects.html'))->not->toContain('fi-ta-header-cell-sorted')
        ->and(addressToldBy($descending) ?? addressToldBy($ascending) ?? addressToldBy($none))->toBeNull();
});

it('never sorts by a column the table does not show as sortable, whatever call asks for it', function (mixed $column): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];
    $calls = apiCallsFromHere();

    $response = clickOn($snapshot, 'sortBy', $column)->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '1', 'page_size' => '25']]])
        ->and(stateOf($response->json('components.0.snapshot'))['sortedBy'])->toBeNull()
        ->and(addressToldBy($response))->toBeNull();
})->with([
    'a column that is not sortable' => ['billingAddress.city'],
    'a column the table does not have' => ['email'],
    'an attribute of the API' => ['created_at'],
    'a list' => [['name']],
    'a number' => [7],
    'nothing' => [null],
]);

it('changes nothing when a call asks for a page or a cursor that is not one', function (string $method, mixed $value): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers?page=2')->getContent())[0];
    $calls = apiCallsFromHere();

    $response = clickOn($snapshot, $method, $value)->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '2', 'page_size' => '25']]])
        ->and(stateOf($response->json('components.0.snapshot')))->toMatchArray(['page' => 2, 'cursor' => null])
        ->and(addressToldBy($response))->toBeNull();
})->with([
    'the page zero' => ['goToPage', 0],
    'a negative page' => ['goToPage', '-1'],
    'a page in text' => ['goToPage', 'two'],
    'a page that is a list' => ['goToPage', [3]],
    'a page with a fraction' => ['goToPage', '1.5'],
    'a cursor that is a list' => ['goToCursor', ['abc']],
    'an empty cursor' => ['goToCursor', ''],
]);

it('refuses a page, a cursor, a sort or a prefix the browser writes straight into the state', function (string $property, mixed $value): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];

    $this->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => [$property => $value], 'calls' => []]],
    ], ['X-Livewire' => '1'])->assertStatus(419);
})->with([
    'the page' => ['page', 3],
    'the cursor' => ['cursor', 'abc'],
    'the sorted column' => ['sortedBy', 'billingAddress.city'],
    'the direction' => ['sortedDescending', true],
    'where the cursor came from' => ['cursorIsFromTheAddress', true],
    'the prefix' => ['addressPrefix', 'other_'],
]);

// One table of a page, alone

it('asks the API only for the table that was clicked, on a page with two tables', function (): void {
    $blocks = tableBlocksOf((string) $this->get('/tables/both')->getContent());

    expect($blocks)->toHaveCount(2)
        ->and(stateOf($blocks[0]))->toMatchArray(['position' => 0, 'addressPrefix' => ''])
        ->and(stateOf($blocks[1]))->toMatchArray(['position' => 1, 'addressPrefix' => 'event_']);

    $calls = apiCallsFromHere();
    $response = clickOn($blocks[0], 'goToPage', '3')->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '3', 'page_size' => '25']]])
        ->and($response->json('components'))->toHaveCount(1)
        ->and(addressToldBy($response))->toBe(['page' => '3', 'cursor' => null, 'sort' => null, 'dir' => null]);
});

// The address

it('reads its page and its sort from the address when the page opens', function (): void {
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/customers?page=3&sort=name&dir=desc')->assertOk()->getContent();

    expect($calls->getArrayCopy())->toBe([['/customers', ['order_by' => 'name', 'order_dir' => 'desc', 'page' => '3', 'page_size' => '25']]])
        ->and($html)->toContain('Showing 51 to 64 of 64 results', 'aria-sort="descending"', 'data-trama-table-address=""')
        ->and(stateOf(tableBlocksOf($html)[0]))->toMatchArray(['page' => 3, 'cursor' => null, 'sortedBy' => 'name', 'sortedDescending' => true]);
});

it('reads its cursor from the address when the page opens', function (): void {
    $cursor = nextCursorIn((string) $this->get('/tables/activity')->getContent());
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/activity?cursor='.urlencode($cursor))->assertOk()->getContent();

    expect($calls->getArrayCopy())->toBe([['/events', ['cursor' => $cursor, 'page_size' => '10']]])
        ->and($html)->toContain('rel="prev"')
        ->and(stateOf(tableBlocksOf($html)[0]))->toMatchArray(['cursor' => $cursor, 'page' => 1]);
});

it('reads the plain names for the first table of a page and the names after its own name for the second', function (): void {
    $cursor = nextCursorIn((string) $this->get('/tables/activity')->getContent());
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/both?page=2&sort=name&event_cursor='.urlencode($cursor).'&event_page=5&customer_page=3')->assertOk()->getContent();
    $blocks = tableBlocksOf($html);

    expect($calls->getArrayCopy())->toBe([
        ['/customers', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '2', 'page_size' => '25']],
        ['/events', ['cursor' => $cursor, 'page_size' => '10']],
    ])
        ->and(stateOf($blocks[0]))->toMatchArray(['page' => 2, 'cursor' => null, 'sortedBy' => 'name'])
        ->and(stateOf($blocks[1]))->toMatchArray(['page' => 1, 'cursor' => $cursor, 'sortedBy' => null])
        ->and($html)->toContain('data-trama-table-address=""', 'data-trama-table-address="event_"');
});

it('never gives the second table what the address says for the first', function (): void {
    $calls = apiCallsFromHere();

    $this->get('/tables/both?page=2&cursor=abc&sort=description')->assertOk();

    // The first table takes the cursor, which its API ignores. The second one starts from nothing.
    expect($calls[1])->toBe(['/events', ['page' => '1', 'page_size' => '10']]);
});

it('tells the browser what the address has to say after a change, under the names of that table', function (): void {
    $html = (string) $this->get('/tables/both')->getContent();
    $blocks = tableBlocksOf($html);
    $cursor = nextCursorIn($html);

    $page = clickOn($blocks[0], 'goToPage', '2')->assertOk();
    $sorted = clickOn($page->json('components.0.snapshot'), 'sortBy', 'name')->assertOk();
    $turned = clickOn($sorted->json('components.0.snapshot'), 'sortBy', 'name')->assertOk();
    $further = clickOn($turned->json('components.0.snapshot'), 'goToPage', '3')->assertOk();
    $events = clickOn($blocks[1], 'goToCursor', $cursor)->assertOk();

    expect(addressToldBy($page))->toBe(['page' => '2', 'cursor' => null, 'sort' => null, 'dir' => null])
        // A sort starts from the first page, which is not written, and the ascending direction is not written either.
        ->and(addressToldBy($sorted))->toBe(['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => null])
        ->and(addressToldBy($turned))->toBe(['page' => null, 'cursor' => null, 'sort' => 'name', 'dir' => 'desc'])
        ->and(addressToldBy($further))->toBe(['page' => '3', 'cursor' => null, 'sort' => 'name', 'dir' => 'desc'])
        ->and(addressToldBy($events))->toBe(['event_page' => null, 'event_cursor' => $cursor, 'event_sort' => null, 'event_dir' => null]);
});

it('says nothing about the address when the page opens, or when the block is only drawn again', function (): void {
    $html = (string) $this->get('/tables/customers?page=2')->getContent();

    expect($html)->not->toContain('&quot;'.TableBlockComponent::ADDRESS_EVENT.'&quot;', '&quot;dispatches&quot;')
        ->and(addressToldBy(clickOn(tableBlocksOf($html)[0], '$refresh')->assertOk()))->toBeNull();
});

it('shows what the address says when the person goes back or forward, without writing the address again', function (): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers?page=3&sort=name&dir=desc')->getContent())[0];
    $calls = apiCallsFromHere();

    $back = clickOn($snapshot, 'showFromAddress', ['page' => '2', 'cursor' => null, 'sort' => null, 'dir' => null])->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '2', 'page_size' => '25']]])
        ->and(stateOf($back->json('components.0.snapshot')))->toMatchArray(['page' => 2, 'sortedBy' => null, 'sortedDescending' => false])
        ->and(addressToldBy($back))->toBeNull();
});

it('ignores a value of the address that is not what it should be, and opens as if it were not there', function (string $query, array $asked): void {
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/customers?'.$query)->assertOk()->getContent();

    expect($calls->getArrayCopy())->toBe([['/customers', $asked]])
        ->and(substr_count($html, 'class="fi-ta-row"'))->toBeGreaterThan(0);
})->with([
    'the page zero' => ['page=0', ['page' => '1', 'page_size' => '25']],
    'a negative page' => ['page=-2', ['page' => '1', 'page_size' => '25']],
    'a page in text' => ['page=two', ['page' => '1', 'page_size' => '25']],
    'a page with a fraction' => ['page=2.5', ['page' => '1', 'page_size' => '25']],
    'a page that is a list' => ['page[]=2', ['page' => '1', 'page_size' => '25']],
    'a page with no value' => ['page=', ['page' => '1', 'page_size' => '25']],
    'a page too long to be a number' => ['page=99999999999999999999', ['page' => '1', 'page_size' => '25']],
    'a direction that is neither' => ['sort=name&dir=sideways', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '25']],
    'a direction that is a list' => ['sort=name&dir[]=desc', ['order_by' => 'name', 'order_dir' => 'asc', 'page' => '1', 'page_size' => '25']],
    'a direction with no column' => ['dir=desc', ['page' => '1', 'page_size' => '25']],
    'a column that is not sortable' => ['sort=billingAddress.city&dir=desc', ['page' => '1', 'page_size' => '25']],
    'a column the table does not have' => ['sort=email', ['page' => '1', 'page_size' => '25']],
    'a column that is a list' => ['sort[]=name', ['page' => '1', 'page_size' => '25']],
    'a cursor that is a list' => ['cursor[]=abc&page=2', ['page' => '2', 'page_size' => '25']],
    'the size of the page' => ['page_size=1000&pageSize=1000', ['page' => '1', 'page_size' => '25']],
]);

it('ignores the same values when they arrive from the back button', function (mixed $address): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers?page=2&sort=name')->getContent())[0];
    $calls = apiCallsFromHere();

    clickOn($snapshot, 'showFromAddress', $address)->assertOk();

    expect($calls->getArrayCopy())->toBe([['/customers', ['page' => '1', 'page_size' => '25']]]);
})->with([
    'a page of zero' => [['page' => '0']],
    'a page that is a list' => [['page' => ['2']]],
    'a column that is not sortable' => [['sort' => 'billingAddress.city', 'dir' => 'desc']],
    'a cursor that is a list' => [['cursor' => ['abc']]],
    'something that is not an address' => ['not an address'],
]);

it('refuses a page with two tables that would use the same names in the address', function (): void {
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/tables/twins'))->toThrow(LogicException::class, 'customer_page');
});

it('lets the first table of a page be shown again further down, since the first one uses the plain names', function (): void {
    $blocks = tableBlocksOf((string) $this->get('/tables/first-and-twin?customer_page=2')->assertOk()->getContent());

    expect(stateOf($blocks[0]))->toMatchArray(['addressPrefix' => '', 'page' => 1])
        ->and(stateOf($blocks[1]))->toMatchArray(['addressPrefix' => 'customer_', 'page' => 2]);
});

// A cursor of the address the API refuses

it('opens on the first page, with one more call and no error, when the API refuses a cursor that came from the address', function (): void {
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/activity?cursor=nonsense')->assertOk()->getContent();
    $snapshot = tableBlocksOf($html)[0];

    expect($calls->getArrayCopy())->toBe([
        ['/events', ['cursor' => 'nonsense', 'page_size' => '10']],
        ['/events', ['page' => '1', 'page_size' => '10']],
    ])
        ->and($html)->toContain('Alan Johnson was moved to another group.', 'rel="next"')->not->toContain('rel="prev"', 'fi-ta-empty-state')
        ->and(stateOf($snapshot))->toMatchArray(['cursor' => null, 'cursorIsFromTheAddress' => false, 'page' => 1]);

    // The address still says the cursor nobody understood. It loses it on the next change.
    $next = nextCursorIn($html);
    $changed = clickOn($snapshot, 'goToCursor', $next)->assertOk();

    expect(addressToldBy($changed))->toBe(['page' => null, 'cursor' => $next, 'sort' => null, 'dir' => null]);
});

it('does the same for a refused cursor of a second table, and writes no cursor for it when the first table changes', function (): void {
    $html = (string) $this->get('/tables/both?event_cursor=nonsense')->assertOk()->getContent();
    $blocks = tableBlocksOf($html);

    expect(stateOf($blocks[1]))->toMatchArray(['cursor' => null, 'addressPrefix' => 'event_'])
        ->and($html)->toContain('Alan Johnson was moved to another group.');
});

it('opens on the first page when the back button leads to a cursor the API refuses', function (): void {
    $html = (string) $this->get('/tables/activity')->getContent();
    $calls = apiCallsFromHere();

    $response = clickOn(tableBlocksOf($html)[0], 'showFromAddress', ['page' => null, 'cursor' => 'nonsense', 'sort' => null, 'dir' => null])->assertOk();

    expect($calls->getArrayCopy())->toBe([
        ['/events', ['cursor' => 'nonsense', 'page_size' => '10']],
        ['/events', ['page' => '1', 'page_size' => '10']],
    ])
        ->and($response->json('components.0.effects.html'))->toContain('Alan Johnson was moved to another group.')
        ->and(stateOf($response->json('components.0.snapshot')))->toMatchArray(['cursor' => null, 'cursorIsFromTheAddress' => false]);
});

it('keeps a good cursor of the address, and remembers where it came from', function (): void {
    $cursor = nextCursorIn((string) $this->get('/tables/activity')->getContent());

    $state = stateOf(tableBlocksOf((string) $this->get('/tables/activity?cursor='.urlencode($cursor))->assertOk()->getContent())[0]);

    expect($state)->toMatchArray(['cursor' => $cursor, 'cursorIsFromTheAddress' => true]);
});

it('still fails, alone, when the API refuses a cursor it handed to the table itself', function (): void {
    $html = (string) $this->get('/tables/activity')->getContent();
    $cursor = nextCursorIn($html);

    // The API gave this cursor a moment ago, and now refuses it: a fault of the API, not something a stranger typed.
    Http::fake(['*/events*' => Http::response(['type' => 'about:blank', 'title' => 'Bad Request', 'status' => 400, 'detail' => 'This cursor is not one this list gave.'], 400)]);

    expect((string) clickOn(tableBlocksOf($html)[0], 'goToCursor', $cursor)->assertOk()->json('components.0.effects.html'))
        ->toContain('class="trama-block-failed"', '<h2 class="fi-empty-state-heading">Something went wrong.</h2>');

    Http::assertSentCount(1);
});

it('never takes for a refused cursor an answer that is about something else', function (int $status): void {
    Http::fake(['*/events*' => Http::response(['type' => 'about:blank', 'title' => 'No', 'status' => $status, 'detail' => 'No.'], $status)]);

    expect((string) $this->get('/tables/activity?cursor=abc')->assertOk()->getContent())->toContain('class="trama-block-failed"');

    // Asked once, or as often as a call that failed is repeated: never once more without the cursor.
    Http::assertNotSent(fn (Request $request): bool => ! str_contains($request->url(), 'cursor=abc'));
})->with([
    'the person may not see the list' => [403],
    'the API failed' => [500],
]);

it('fails as any list does, alone, when the API refuses it with no cursor of the address in it', function (): void {
    Http::fake(['*/events*' => Http::response(['type' => 'about:blank', 'title' => 'Bad Request', 'status' => 400, 'detail' => 'No.'], 400)]);

    expect((string) $this->get('/tables/activity')->assertOk()->getContent())
        ->toContain('class="trama-block-failed"', '<h2 class="fi-empty-state-heading">Something went wrong.</h2>');

    Http::assertSentCount(1);
});

// A page that no longer exists

it('goes back to the last page there is when the page asked for has no records and the list has some', function (): void {
    $calls = apiCallsFromHere();

    $html = (string) $this->get('/tables/customers?page=99')->assertOk()->getContent();

    expect($calls->getArrayCopy())->toBe([
        ['/customers', ['page' => '99', 'page_size' => '25']],
        ['/customers', ['page' => '3', 'page_size' => '25']],
    ])
        ->and($html)->toContain('Showing 51 to 64 of 64 results')->not->toContain('fi-ta-empty-state')
        ->and(stateOf(tableBlocksOf($html)[0])['page'])->toBe(3);
});

it('writes the last page in the address when a click led past it', function (): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];

    $response = clickOn($snapshot, 'goToPage', '7')->assertOk();

    expect(addressToldBy($response))->toBe(['page' => '3', 'cursor' => null, 'sort' => null, 'dir' => null])
        ->and($response->json('components.0.effects.html'))->toContain('Showing 51 to 64 of 64 results');
});

it('works out the last page from the total when the API does not say how many pages there are', function (): void {
    Http::fake(['*/customers*' => Http::sequence()
        ->push(['items' => [], '_meta' => ['pagination' => ['total' => 64, 'page' => 9, 'page_size' => 25]]])
        ->push(['items' => [], '_meta' => ['pagination' => ['total' => 64, 'page' => 3, 'page_size' => 25]]]),
    ]);

    $html = (string) $this->get('/tables/customers?page=9')->assertOk()->getContent();

    // It asks once more, for the last page, and never a third time.
    Http::assertSentCount(2);

    expect(stateOf(tableBlocksOf($html)[0])['page'])->toBe(3);
});

// The empty state

it('shows a title in the language of the application, and no icon, when the table says nothing about its empty state', function (string $locale, string $title): void {
    app()->setLocale($locale);
    Http::fake(['*/customers*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]])]);

    $html = (string) $this->get('/tables/customers')->assertOk()->getContent();

    expect($html)->toContain('fi-ta-empty-state', $title)
        ->not->toContain('fi-ta-empty-state-icon-bg', 'fi-ta-empty-state-description', 'fi-pagination', '<table');
})->with([
    'in English' => ['en', 'No records found.'],
    'in Brazilian Portuguese' => ['pt_BR', 'Nenhum registro encontrado.'],
]);

it('shows the title, the description and the icon the table gives, for whoever is signed in', function (): void {
    Http::fake(['*/events*' => Http::response(['items' => [], '_meta' => ['pagination' => ['next_cursor' => null, 'previous_cursor' => null, 'page_size' => 10]]])]);

    $html = (string) $this->get('/tables/activity')->assertOk()->getContent();

    expect($html)
        ->toContain('Nothing happened yet, Ana Souza', 'What happens to customers will show up here.')
        ->toContain('fi-ta-empty-state-icon-bg', (string) app(IconRenderer::class)->render(Icon::Clock, IconSize::Large))
        ->not->toContain('No records found.');
});

it('builds an empty state from its title, with a description and an icon in the style of the title', function (): void {
    $plain = (new EmptyStateFactory)->title('No customers yet');
    $full = (new EmptyStateFactory)->title('No customers yet', fn (TitleStyle $title) => $title->icon(Icon::Users)->description('They will show up here.'));

    expect($plain->title->text)->toBe('No customers yet')
        ->and($plain->title->style->description)->toBeNull()
        ->and($plain->title->style->icon)->toBeNull()
        ->and($full->title->style->description)->toBe('They will show up here.')
        ->and($full->title->style->icon?->icon)->toBe(Icon::Users);
});

it('has pages of 25 records until a table says otherwise in config()', function (): void {
    expect((new CustomerTable)->config(new TableConfig)->request->resolvedPageSize())->toBe(25)
        ->and((new EventTable)->config(new TableConfig)->request->resolvedPageSize())->toBe(10);
});

// Guarded, and with nothing of a record in its state

it('sends a block whose session ended to the login on a page change, and asks the API nothing', function (string $method, string $value): void {
    $snapshot = tableBlocksOf((string) $this->get('/tables/customers')->getContent())[0];

    // The person signed out in another tab.
    session()->forget(PanelSessions::key('tables'));
    session()->save();

    $calls = apiCallsFromHere();
    $response = clickOn($snapshot, $method, $value)->assertOk();

    expect($calls->getArrayCopy())->toBe([])
        ->and($response->json('components.0.effects.redirect'))->toBe('http://localhost/tables/login?redirectTo=%2Ftables%2Fcustomers')
        ->and($response->json('components.0.effects.html') ?? '')->not->toContain('Ada Lovelace')
        ->and(addressToldBy($response))->toBeNull();
})->with([
    'a page change' => ['goToPage', '2'],
    'a sort' => ['sortBy', 'name'],
    'the back button' => ['showFromAddress', 'anything'],
]);

it('keeps nothing of a record in its state after a page change and a sort', function (): void {
    $html = (string) $this->get('/tables/customers')->getContent();
    $opened = tableBlocksOf($html)[0];

    $changed = clickOn($opened, 'goToPage', '2')->assertOk()->json('components.0.snapshot');
    $sorted = clickOn($changed, 'sortBy', 'name')->assertOk()->json('components.0.snapshot');

    foreach ([$opened, $changed, $sorted] as $snapshot) {
        $state = stateOf($snapshot);
        $names = array_keys($state);
        sort($names);

        // The filters are the one thing that is not a single value: the text of each, by its name. This table declares none.
        // The values of the address are text by name, and this page has none; a table of no reference waits for none.
        expect($names)->toBe(['acting', 'actionData', 'addressPrefix', 'cursor', 'cursorIsFromTheAddress', 'filters', 'layer', 'opener', 'page', 'pageClass', 'pageRoute', 'panelClass', 'position', 'reference', 'routeValues', 'size', 'sortedBy', 'sortedDescending', 'waiting'])
            ->and($state['filters'])->toBe([[], ['s' => 'arr']])
            ->and($state['routeValues'])->toBe([[], ['s' => 'arr']])
            // Nothing was typed in the modal of an action: there is none.
            ->and($state['actionData'])->toBe([[], ['s' => 'arr']])
            ->and(array_filter(array_diff_key($state, ['filters' => 0, 'routeValues' => 0, 'actionData' => 0]), static fn (mixed $value): bool => ! is_scalar($value) && $value !== null))->toBe([])
            ->and($snapshot)->not->toContain('Lovelace', 'Dijkstra', '@example.com', 'Lisbon', 'Retail');
    }

    expect(stateOf($sorted))->toEqual([
        'panelClass' => TablesPanel::class,
        'pageClass' => CustomerListPage::class,
        'pageRoute' => 'tables/customers',
        'position' => 0,
        'addressPrefix' => '',
        'page' => 1,
        'cursor' => null,
        'sortedBy' => 'name',
        'sortedDescending' => false,
        'cursorIsFromTheAddress' => false,
        'filters' => [[], ['s' => 'arr']],
        'size' => null,
        'routeValues' => [[], ['s' => 'arr']],
        'reference' => '',
        'waiting' => false,
        'layer' => '',
        'opener' => -1,
        'acting' => null,
        'actionData' => [[], ['s' => 'arr']],
    ]);
});

// The debug panel

it('shows a page change and a sort in the debug panel, each with its call to the API', function (string $method, string $value): void {
    config()->set('app.debug', true);
    Route::middleware('web')->group(DebugShopPanel::routes());
    Route::getRoutes()->refreshNameLookups();

    $this->post('/debug-shop/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $snapshot = tableBlocksOf((string) $this->get('/debug-shop/customers')->getContent())[0];
    $response = clickOn($snapshot, $method, $value)->assertOk();

    $entries = array_values(array_filter($response->json('components.0.effects.dispatches'), static fn (array $sent): bool => $sent['name'] === 'trama-plugin-footer'));

    expect($entries)->toHaveCount(1)
        ->and($entries[0]['params']['html'])->toContain('Update of CustomerTable', 'CustomerSource', 'GET', '/customers', '200')
        ->and(addressToldBy($response))->not->toBeNull();
})->with([
    'a page change' => ['goToPage', '2'],
    'a sort' => ['sortBy', 'name'],
]);
