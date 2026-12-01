<?php

declare(strict_types=1);

use Livewire\Livewire;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\SortDirection;
use Trama\Screen\Table\TableRenderer;
use Trama\Screen\Table\TextCellViewData;

function drawTable(array $rows, ?string $sortedBy = null, SortDirection $direction = SortDirection::Ascending): string
{
    $column = new ColumnFactory;

    return app(TableRenderer::class)->render(
        columns: [
            $column->text('name')->sortable(),
            $column->text('billingAddress.city'),
            $column->text('orders')->label('Orders placed')->sortable(),
        ],
        rows: $rows,
        sortedBy: $sortedBy,
        sortDirection: $direction,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData(title: 'No customers yet', description: 'They will show up here.'),
    )->render();
}

function customers(): array
{
    return [
        ['id' => 7, 'name' => 'Ada Lovelace', 'billingAddress' => ['city' => 'London'], 'orders' => 12],
        ['id' => 9, 'name' => 'Alan Turing', 'billingAddress' => ['city' => 'Manchester'], 'orders' => 21],
    ];
}

it('labels a column from its name, or with the label it was given', function (): void {
    $column = new ColumnFactory;

    expect($column->text('billingAddress.zipCode')->resolvedLabel())->toBe('Zip code')
        ->and($column->text('orders')->label('Orders placed')->resolvedLabel())->toBe('Orders placed')
        ->and($column->text('name')->isSortable())->toBeFalse()
        ->and($column->text('name')->sortable()->isSortable())->toBeTrue();
});

it('turns the value of a row into the text of a cell', function (mixed $value, string $text): void {
    $data = (new ColumnFactory)->text('anything')->viewData($value);

    expect($data)->toBeInstanceOf(TextCellViewData::class)->and($data->text)->toBe($text);
})->with([
    ['Ada', 'Ada'],
    [12, '12'],
    [1.5, '1.5'],
    [null, ''],
    [['not', 'text'], ''],
]);

it('draws one row for each record, reaching nested values with dots', function (): void {
    $html = drawTable(customers());

    expect(substr_count($html, 'class="fi-ta-row"'))->toBe(2)
        ->and($html)->toContain('wire:key="row-7"')
        ->toContain('Ada Lovelace')
        ->toContain('Manchester')
        ->toContain('21')
        ->toContain('Orders placed')
        ->toContain('City')
        ->not->toContain('fi-ta-empty-state');
});

it('offers sorting only on the columns that ask for it', function (): void {
    $html = drawTable(customers());

    expect(substr_count($html, 'fi-ta-header-cell-sort-btn'))->toBe(2)
        ->and($html)->toContain('wire:click="sortBy(&quot;name&quot;)"')
        ->toContain('wire:click="sortBy(&quot;orders&quot;)"')
        ->not->toContain('sortBy(&quot;billingAddress.city&quot;)');
});

it('says which column the table is sorted by, and in which direction', function (): void {
    expect(drawTable(customers()))->not->toContain('fi-ta-header-cell-sorted');

    expect(drawTable(customers(), 'name'))
        ->toContain('fi-ta-header-cell-sorted')
        ->toContain('aria-sort="ascending"');

    expect(drawTable(customers(), 'orders', SortDirection::Descending))
        ->toContain('aria-sort="descending"');
});

it('shows its empty state, and no table, when there are no rows', function (): void {
    $html = drawTable([]);

    expect($html)
        ->toContain('fi-ta-empty-state')
        ->toContain('No customers yet')
        ->toContain('They will show up here.')
        ->not->toContain('<table');
});

it('escapes what a row carries', function (): void {
    $html = drawTable([['id' => 1, 'name' => '<script>alert(1)</script>', 'orders' => 0]]);

    expect($html)->not->toContain('<script>alert(1)');
});

it('writes a call to the server that cannot be broken out of', function (): void {
    $attribute = (string) (new ServerCall('sortBy', '"); alert(1); ("'))->writeClickAttribute();

    expect($attribute)->toStartWith('wire:click="sortBy(')
        ->and(substr_count($attribute, '"'))->toBe(2)
        ->and($attribute)->not->toContain("'");
});

it('sorts the table of the gallery, and turns the direction on a second click', function (): void {
    Livewire::test(GalleryStory::class, ['story' => 'table'])
        ->assertSeeInOrder(['Ada Lovelace', 'Grace Hopper', 'Alan Turing'])
        ->call('sortBy', 'name')
        ->assertSet('sortedBy', 'name')
        ->assertSet('sortedDescending', false)
        ->assertSeeInOrder(['Ada Lovelace', 'Alan Turing', 'Grace Hopper'])
        ->call('sortBy', 'name')
        ->assertSet('sortedDescending', true)
        ->assertSeeInOrder(['Margaret Hamilton', 'Grace Hopper', 'Alan Turing'])
        ->call('sortBy', 'orders')
        ->assertSet('sortedDescending', false)
        ->assertSeeInOrder(['Margaret Hamilton', 'Grace Hopper', 'Ada Lovelace', 'Alan Turing']);
});
