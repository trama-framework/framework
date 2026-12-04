<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;
use Trama\Tests\Fixtures\Pages\ShopPanel;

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

function benchTable(int $rows): string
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
            $column->text('orders')->sortable(),
            $column->text('createdAt')->sortable(),
        ],
        rows: $records,
        sortedBy: 'name',
        sortDirection: SortDirection::Ascending,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData(title: 'No customers yet', description: 'They will show up here.'),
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
 */
function benchPanel(): void
{
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');

    Route::middleware('web')->group(ShopPanel::routes());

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

    Http::fake(['*/customers*' => Http::response([
        'items' => $records,
        '_meta' => ['pagination' => ['total' => 64, 'page' => 1, 'page_size' => 25, 'total_pages' => 3], 'can' => ['create' => true]],
    ])]);

    session()->put(PanelSessions::key('shop'), app(PanelSessions::class)->sealed(
        new Session('a-token', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));
}

/**
 * The update of the table block of a page, as the browser sends it: one
 * request to the address of Livewire, with the state the page handed out.
 */
function benchBlockUpdate(string $snapshot): string
{
    return (string) test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => '$refresh', 'params' => []]]]],
    ], ['X-Livewire' => '1'])->assertOk()->getContent();
}

function benchPage(string $address): string
{
    return (string) test()->get($address)->assertOk()->getContent();
}

it('draws within its budget', function (): void {
    benchPanel();

    preg_match('/wire:snapshot="([^"]+)"/', benchPage('/shop/customers'), $found);
    $snapshot = html_entity_decode($found[1] ?? '', ENT_QUOTES);

    /** @var array<string, array{draw: Closure, milliseconds: float, bytes: int}> $cases what is drawn, and the most it may take and weigh */
    $cases = [
        'Table, 50 rows and 5 columns' => ['draw' => fn (): string => benchTable(50), 'milliseconds' => 2.0, 'bytes' => 50_000],
        'Table, 100 rows and 5 columns' => ['draw' => fn (): string => benchTable(100), 'milliseconds' => 4.0, 'bytes' => 95_000],
        'One text field' => ['draw' => fn (): string => benchTextFields(1), 'milliseconds' => 0.2, 'bytes' => 1_000],
        'Form of 40 text fields' => ['draw' => fn (): string => benchTextFields(40), 'milliseconds' => 5.0, 'bytes' => 40_000],
        'Form of 10 selects' => ['draw' => fn (): string => benchSelects(10), 'milliseconds' => 2.0, 'bytes' => 20_000],
        'Request to a page, its shell and its menu, no block' => ['draw' => fn (): string => benchPage('/shop/empty'), 'milliseconds' => 5.0, 'bytes' => 27_000],
        'Request to a page with one table block, 25 rows and 3 columns' => ['draw' => fn (): string => benchPage('/shop/customers'), 'milliseconds' => 9.0, 'bytes' => 43_000],
        'Update of that table block, one request' => ['draw' => fn (): string => benchBlockUpdate($snapshot), 'milliseconds' => 6.0, 'bytes' => 20_000],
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

    foreach ($cases as $name => $case) {
        $measured = measure($case['draw']);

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

    file_put_contents(__DIR__.'/results.md', implode("\n", $lines)."\n");

    expect($over)->toBe([]);
});
