<?php

declare(strict_types=1);

use Trama\Data\SortDirection;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;

/*
 * How long the server takes to draw a table and a field, and how much HTML
 * it sends. "make bench" runs this and writes results.md next to this file.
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

it('draws within its budget', function (): void {
    /** @var array<string, array{draw: Closure, milliseconds: float, bytes: int}> $cases what is drawn, and the most it may take and weigh */
    $cases = [
        'Table, 50 rows and 5 columns' => ['draw' => fn (): string => benchTable(50), 'milliseconds' => 2.0, 'bytes' => 50_000],
        'Table, 100 rows and 5 columns' => ['draw' => fn (): string => benchTable(100), 'milliseconds' => 4.0, 'bytes' => 95_000],
        'One text field' => ['draw' => fn (): string => benchTextFields(1), 'milliseconds' => 0.2, 'bytes' => 1_000],
        'Form of 40 text fields' => ['draw' => fn (): string => benchTextFields(40), 'milliseconds' => 5.0, 'bytes' => 40_000],
        'Form of 10 selects' => ['draw' => fn (): string => benchSelects(10), 'milliseconds' => 2.0, 'bytes' => 20_000],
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
