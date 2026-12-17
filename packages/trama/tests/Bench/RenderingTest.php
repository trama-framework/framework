<?php

declare(strict_types=1);

use App\Panels\GitHubPanel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Model;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\RowLeads;
use Trama\Screen\Table\TableRenderer;
use Trama\Tests\Fixtures\GitHubRecordings;
use Trama\Tests\Fixtures\Pages\ShopPanel;
use Trama\Tests\Fixtures\Plugins\DebugShopPanel;
use Trama\Tests\Fixtures\Plugins\SilentShopPanel;
use Trama\Tests\Fixtures\Plugins\SupportedShopPanel;

/*
 * How long the server takes to draw a table, a field and a page with its
 * block, and how much HTML it sends. "make bench" runs this and writes results.md next to this file.
 * It runs with the opcode cache of PHP on, as every production server does:
 * without it, most of the time measured is PHP reading the same file again.
 *
 * The size never changes from one machine to another, so it has a tight
 * budget. The time does, so its budget is loose: it catches a change that
 * makes drawing several times slower, not a slow machine.
 */

const RUNS = 30;

/**
 * @return array{milliseconds: float, bytes: int}
 */
function measure(Closure $draw): array
{
    // The first run compiles the views. It is not counted.
    $html = $draw();
    $times = [];

    foreach (range(1, RUNS) as $run) {
        $start = hrtime(true);
        $draw();
        $times[] = (hrtime(true) - $start) / 1_000_000;
    }

    sort($times);

    return ['milliseconds' => round($times[intdiv(RUNS, 2)], 3), 'bytes' => strlen($html)];
}

/**
 * @param  bool  $opens  whether each row opens a page: then each is a link, with its address
 */
function benchTable(int $rows, bool $opens = false): string
{
    $column = new ColumnFactory;
    $records = [];

    foreach (range(1, $rows) as $id) {
        $records[] = [
            'id' => $id,
            'name' => "Customer number {$id}",
            'email' => "customer{$id}@example.com",
            'billingAddress' => ['city' => 'Lisbon'],
            'orders' => $id * 3,
            'createdAt' => '2026-11-23',
        ];
    }

    return app(TableRenderer::class)->render(
        columns: [
            $column->text('name')->sortable(),
            $column->text('email')->sortable(),
            $column->text('billingAddress.city'),
            $column->number('orders')->sortable(),
            $column->text('createdAt')->sortable(),
        ],
        rows: $records,
        sortedBy: 'name',
        sortDirection: SortDirection::Ascending,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData(title: 'No customers yet', description: 'They will show up here.'),
        // The address is written here, as text: what is measured is what the links of the rows add to the drawing.
        rowAddress: $opens ? static fn (array|Model $row): RowLeads => new RowLeads('/shop/customers/'.(is_array($row) && is_int($row['id']) ? $row['id'] : 0)) : null,
    )->render();
}

function benchTextFields(int $fields): string
{
    $factory = new FieldFactory;
    $renderer = app(FieldRenderer::class);
    $html = '';

    foreach (range(1, $fields) as $number) {
        $html .= $renderer->render($factory->text("field{$number}")->required(), 'A value', [], "formData.field{$number}")->render();
    }

    return $html;
}

function benchSelects(int $fields): string
{
    $factory = new FieldFactory;
    $renderer = app(FieldRenderer::class);
    $html = '';

    foreach (range(1, $fields) as $number) {
        $field = $factory->select("field{$number}")->options(['active' => 'Active', 'blocked' => 'Blocked', 'pending' => 'Pending']);
        $html .= $renderer->render($field, 'active', [], "formData.field{$number}")->render();
    }

    return $html;
}

/**
 * A panel with a menu and a page with one table block, for somebody signed
 * in, over an API that answers at once with 25 records: what is measured is
 * the request to the page, from the route to the HTML, and not the network.
 *
 * The same shop is there twice more with the debug plugin named: once
 * registered in debug mode, where the plugin draws, and once outside it,
 * where naming the plugin has to cost nothing.
 */
function benchPanel(): void
{
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');

    Route::middleware('web')->group(ShopPanel::routes());
    Route::middleware('web')->group(SilentShopPanel::routes());
    Route::middleware('web')->group(SupportedShopPanel::routes());

    // The plugin of the support code is a file of the demo, with its view.
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    config()->set('app.debug', true);
    Route::middleware('web')->group(DebugShopPanel::routes());
    config()->set('app.debug', false);

    $records = [];

    foreach (range(1, 25) as $id) {
        $records[] = [
            'id' => (string) $id,
            'name' => "Customer number {$id}",
            'email' => "customer{$id}@example.com",
            'blocked' => false,
            'billing_address' => ['zip_code' => '1000-100', 'street' => '10 Market Street', 'city' => 'Lisbon'],
            'group' => ['id' => '1', 'label' => 'Retail'],
            'created_at' => '2026-01-01T09:00:00Z',
            '_meta' => ['version' => '1', 'can' => ['update' => true]],
        ];
    }

    $github = new GitHubRecordings;

    // GitHub is answered by its recordings, and the demo API by 25 customers, or the first of them.
    Http::fake(static fn (Request $request) => match (true) {
        str_starts_with($request->url(), 'https://api.github.com/') => $github->response($request),
        str_contains($request->url(), '/customers/1') => Http::response($records[0]),
        default => Http::response([
            'items' => $records,
            '_meta' => ['pagination' => ['total' => 64, 'page' => 1, 'page_size' => 25, 'total_pages' => 3], 'can' => ['create' => true]],
        ]),
    });

    // The panel over GitHub, over its recorded answers.
    Route::middleware('web')->group(GitHubPanel::routes());
    session()->put(PanelSessions::key('github'), app(PanelSessions::class)->sealed(new Session('a-token', null, new User('9001', 'Ana of Acme', username: 'acme-ana'), ['repo', 'read:org'])));

    foreach (['shop', 'silent-shop', 'debug-shop', 'supported-shop'] as $panel) {
        session()->put(PanelSessions::key($panel), app(PanelSessions::class)->sealed(
            new Session('a-token', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
        ));
    }
}

/** The state of the table block of a page, as the page hands it out. */
function benchSnapshot(string $address): string
{
    preg_match('/wire:snapshot="([^"]+)"/', benchPage($address), $found);

    return html_entity_decode($found[1] ?? '', ENT_QUOTES);
}

/** Something drawn in debug mode, which is then left as it was. */
function inDebugMode(Closure $draw): string
{
    config()->set('app.debug', true);

    try {
        return $draw();
    } finally {
        config()->set('app.debug', false);
    }
}

/**
 * The update of the table block of a page, as the browser sends it: one
 * request to the address of Livewire, with the state the page handed out.
 */
function benchBlockUpdate(string $snapshot, string $method = '$refresh', string ...$parameters): string
{
    return (string) test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $parameters]]]],
    ], ['X-Livewire' => '1'])->assertOk()->getContent();
}

/** A table with its numbered pages under it, as a table block draws it. */
function benchTableInPages(int $rows): string
{
    $column = new ColumnFactory;
    $records = [];

    foreach (range(1, $rows) as $id) {
        $records[] = ['id' => $id, 'name' => "Customer number {$id}", 'email' => "customer{$id}@example.com", 'orders' => $id * 3];
    }

    return app(TableRenderer::class)->render(
        columns: [$column->text('name')->sortable(), $column->text('email')->sortable(), $column->number('orders')],
        rows: $records,
        sortedBy: 'name',
        sortDirection: SortDirection::Ascending,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData(title: 'No customers yet', description: null),
        pagination: new Pagination(total: 5000, page: 100, pageSize: $rows, totalPages: 200),
        addressPrefix: '',
    )->render();
}

function benchPage(string $address): string
{
    return (string) test()->get($address)->assertOk()->getContent();
}

it('draws within its budget', function (): void {
    benchPanel();

    $snapshot = benchSnapshot('/shop/customers');
    $filteredSnapshot = benchSnapshot('/shop/filtered?filter[name]=customer');
    $silentSnapshot = benchSnapshot('/silent-shop/customers');
    $debugSnapshot = inDebugMode(fn (): string => benchSnapshot('/debug-shop/customers'));

    /** @var array<string, array{draw: Closure, milliseconds: float, bytes: int}> $cases what is drawn, and the most it may take and weigh */
    $cases = [
        'Table, 50 rows and 5 columns' => ['draw' => fn (): string => benchTable(50), 'milliseconds' => 2.0, 'bytes' => 50_000],
        // The same table when each row opens a page: a link over each cell, with its address.
        'Table, 50 rows and 5 columns, each row a link to a page' => ['draw' => fn (): string => benchTable(50, opens: true), 'milliseconds' => 2.5, 'bytes' => 66_000],
        'Table, 100 rows and 5 columns' => ['draw' => fn (): string => benchTable(100), 'milliseconds' => 4.0, 'bytes' => 95_000],
        'Table, 25 rows and 3 columns, with its numbered pages' => ['draw' => fn (): string => benchTableInPages(25), 'milliseconds' => 2.0, 'bytes' => 22_000],
        'One text field' => ['draw' => fn (): string => benchTextFields(1), 'milliseconds' => 0.2, 'bytes' => 1_000],
        'Form of 40 text fields' => ['draw' => fn (): string => benchTextFields(40), 'milliseconds' => 5.0, 'bytes' => 40_000],
        'Form of 10 selects' => ['draw' => fn (): string => benchSelects(10), 'milliseconds' => 2.0, 'bytes' => 20_000],
        'Request to a page, its shell and its menu, no block' => ['draw' => fn (): string => benchPage('/shop/empty'), 'milliseconds' => 5.0, 'bytes' => 27_000],
        'Request to a page with one table block, 25 rows and 3 columns' => ['draw' => fn (): string => benchPage('/shop/customers'), 'milliseconds' => 9.0, 'bytes' => 43_000],
        'Update of that table block, one request' => ['draw' => fn (): string => benchBlockUpdate($snapshot), 'milliseconds' => 6.0, 'bytes' => 20_000],
        // A click on the pagination, and one on the header of a sortable column: the state of the block, one call to the API, the table again.
        'A page change of that table block, one request' => ['draw' => fn (): string => benchBlockUpdate($snapshot, 'goToPage', '2'), 'milliseconds' => 6.0, 'bytes' => 20_000],
        'A sort of that table block, one request' => ['draw' => fn (): string => benchBlockUpdate($snapshot, 'sortBy', 'name'), 'milliseconds' => 6.0, 'bytes' => 20_000],
        // The same table with two filters, a text and a select: the row above it, and one of its buttons pressed.
        'Request to that page when its table declares two filters' => ['draw' => fn (): string => benchPage('/shop/filtered'), 'milliseconds' => 9.0, 'bytes' => 46_000],
        // A select whose options are the records of a source: one more call when the page opens, and its options in the HTML.
        'Request to that page when its table has a select with options from a source' => ['draw' => fn (): string => benchPage('/shop/chosen'), 'milliseconds' => 9.0, 'bytes' => 48_000],
        'The filters of that table cleared, one request' => ['draw' => fn (): string => benchBlockUpdate($filteredSnapshot, 'clearFilters'), 'milliseconds' => 6.0, 'bytes' => 25_500],
        // A display of six values of one record: the call that finds it, and the values.
        'Request to a page with one display of six values' => ['draw' => fn (): string => benchPage('/shop/card'), 'milliseconds' => 9.0, 'bytes' => 26_000],
        // A section with two columns, two to one, each a display of the same record: the organisers around two blocks.
        'Request to a page of a section with two columns, a display in each' => ['draw' => fn (): string => benchPage('/shop/section'), 'milliseconds' => 9.0, 'bytes' => 27_500],
        // Two tables and a display that load apart: the page is drawn with their skeletons, and nothing is asked of an API.
        'Request to a page of three blocks that load apart, drawn without them' => ['draw' => fn (): string => benchPage('/shop/lazy'), 'milliseconds' => 9.0, 'bytes' => 50_000],
        // Two tables whose page sizes the person chooses: the select at the foot of each.
        'Request to a page of two tables whose page sizes the person chooses' => ['draw' => fn (): string => benchPage('/shop/sized'), 'milliseconds' => 9.0, 'bytes' => 49_500],
        // The dashboard over GitHub: a display, two tables and two that load apart, in columns and sections, over the recorded answers.
        'Request to the dashboard of the panel over GitHub' => ['draw' => fn (): string => benchPage('/github'), 'milliseconds' => 9.0, 'bytes' => 60_000],
        // The debug plugin. Outside debug mode, naming it changes neither the page nor its size.
        'That page, the debug plugin named, outside debug mode' => ['draw' => fn (): string => benchPage('/silent-shop/customers'), 'milliseconds' => 9.0, 'bytes' => 43_000],
        'That update, the debug plugin named, outside debug mode' => ['draw' => fn (): string => benchBlockUpdate($silentSnapshot), 'milliseconds' => 6.0, 'bytes' => 20_000],
        'That page, in debug mode, no plugin' => ['draw' => fn (): string => inDebugMode(fn (): string => benchPage('/shop/customers')), 'milliseconds' => 9.0, 'bytes' => 43_000],
        'That page, in debug mode, the debug plugin named' => ['draw' => fn (): string => inDebugMode(fn (): string => benchPage('/debug-shop/customers')), 'milliseconds' => 11.0, 'bytes' => 60_000],
        'That update, in debug mode, no plugin' => ['draw' => fn (): string => inDebugMode(fn (): string => benchBlockUpdate($snapshot)), 'milliseconds' => 6.0, 'bytes' => 20_000],
        // A plugin of a project that draws in every environment: the support code of the demo.
        'That page, with the support code of the demo' => ['draw' => fn (): string => benchPage('/supported-shop/customers'), 'milliseconds' => 9.0, 'bytes' => 43_000],
        'That update, in debug mode, the debug plugin named' => ['draw' => fn (): string => inDebugMode(fn (): string => benchBlockUpdate($debugSnapshot)), 'milliseconds' => 7.0, 'bytes' => 28_500],
    ];

    // The most the debug plugin may add to the same thing without it. Two medians of the same request differ by up
    // to 0.4 ms from one run to the next on one machine, so a budget under that would fail by chance: outside debug
    // mode, where naming the plugin has to cost nothing, the budget is that noise and no more.
    /** @var array<string, array{with: string, without: string, milliseconds: float}> $differences */
    $differences = [
        'The debug plugin on a page, in debug mode' => ['with' => 'That page, in debug mode, the debug plugin named', 'without' => 'That page, in debug mode, no plugin', 'milliseconds' => 2.0],
        'The debug plugin on an update, in debug mode' => ['with' => 'That update, in debug mode, the debug plugin named', 'without' => 'That update, in debug mode, no plugin', 'milliseconds' => 1.0],
        'The debug plugin named on a page, outside debug mode' => ['with' => 'That page, the debug plugin named, outside debug mode', 'without' => 'Request to a page with one table block, 25 rows and 3 columns', 'milliseconds' => 0.5],
        'The support code of the demo on a page' => ['with' => 'That page, with the support code of the demo', 'without' => 'Request to a page with one table block, 25 rows and 3 columns', 'milliseconds' => 0.5],
        'The links of 50 rows of 5 columns, next to the same table without them' => ['with' => 'Table, 50 rows and 5 columns, each row a link to a page', 'without' => 'Table, 50 rows and 5 columns', 'milliseconds' => 0.5],
        'A page change, next to the same block only drawn again' => ['with' => 'A page change of that table block, one request', 'without' => 'Update of that table block, one request', 'milliseconds' => 0.5],
        'The debug plugin named on an update, outside debug mode' => ['with' => 'That update, the debug plugin named, outside debug mode', 'without' => 'Update of that table block, one request', 'milliseconds' => 0.5],
    ];

    $lines = [
        '# Rendering',
        '',
        'Written by `make bench`. The time is the median of '.RUNS.' runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.',
        '',
        '| What is drawn | Time | Budget | Size | Budget |',
        '|---|---|---|---|---|',
    ];

    $over = [];
    $took = [];

    foreach ($cases as $name => $case) {
        $measured = measure($case['draw']);
        $took[$name] = $measured['milliseconds'];

        $lines[] = sprintf(
            '| %s | %.3f ms | %.1f ms | %s B | %s B |',
            $name,
            $measured['milliseconds'],
            $case['milliseconds'],
            number_format($measured['bytes']),
            number_format($case['bytes']),
        );

        if ($measured['milliseconds'] > $case['milliseconds'] || $measured['bytes'] > $case['bytes']) {
            $over[] = $name;
        }
    }

    $lines = [...$lines, '', 'What is added to the same thing without it: the debug plugin, the links of the rows of a table, and a page change next to a block that is only drawn again. Past its budget, the build fails.', '', '| What is added | Time | Budget |', '|---|---|---|'];

    foreach ($differences as $name => $difference) {
        $added = $took[$difference['with']] - $took[$difference['without']];

        $lines[] = sprintf('| %s | %+.3f ms | %.1f ms |', $name, $added, $difference['milliseconds']);

        if ($added > $difference['milliseconds']) {
            $over[] = $name;
        }
    }

    file_put_contents(__DIR__.'/results.md', implode("\n", $lines)."\n");

    expect($over)->toBe([]);
});
