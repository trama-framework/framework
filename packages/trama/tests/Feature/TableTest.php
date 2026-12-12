<?php

declare(strict_types=1);

use Livewire\Livewire;
use Trama\Data\SortDirection;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Gallery\GalleryTable;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\ServerCall;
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

it('draws an icon in its empty state only when one is given', function (): void {
    $column = new ColumnFactory;

    $draw = fn (EmptyStateViewData $emptyState): string => app(TableRenderer::class)->render(
        columns: [$column->text('name')],
        rows: [],
        sortedBy: null,
        sortDirection: SortDirection::Ascending,
        sortMethod: null,
        emptyState: $emptyState,
    )->render();

    $icon = app(IconRenderer::class)->render(Icon::Users, IconSize::Large);

    expect($draw(new EmptyStateViewData('No customers yet', null)))->not->toContain('fi-ta-empty-state-icon-bg', '<svg')
        ->and($draw(new EmptyStateViewData('No customers yet', null, $icon)))->toContain('fi-ta-empty-state-icon-bg', (string) $icon);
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

it('sorts the table of the gallery, and turns the direction on a second click on the same column', function (): void {
    Livewire::test(GalleryTable::class, ['story' => 'table', 'case' => 0])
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

it('takes the sort of the gallery away on a third click on the same column', function (): void {
    Livewire::test(GalleryTable::class, ['story' => 'table', 'case' => 0])
        ->call('sortBy', 'name')
        ->call('sortBy', 'name')
        ->assertSet('sortedBy', 'name')
        ->assertSet('sortedDescending', true)
        ->call('sortBy', 'name')
        ->assertSet('sortedBy', null)
        ->assertSet('sortedDescending', false)
        ->assertSeeInOrder(['Ada Lovelace', 'Grace Hopper', 'Alan Turing'])
        ->assertDontSeeHtml('fi-ta-header-cell-sorted');
});

it('cuts the tables of the gallery in pages, by number and by cursor, each on its own', function (): void {
    $numbered = Livewire::test(GalleryTable::class, ['story' => 'table', 'case' => 2]);
    $byCursor = Livewire::test(GalleryTable::class, ['story' => 'table', 'case' => 5]);

    $numbered->assertSee('Showing 1 to 5 of 47 results')
        ->assertSeeHtml('wire:click="goToPage(&quot;10&quot;)"')
        ->call('goToPage', '10')
        ->assertSet('page', 10)
        ->assertSee('Showing 46 to 47 of 47 results');

    // The table by cursor did not move: it still offers its second page, and no previous one.
    $byCursor->assertSeeHtml('wire:click="goToCursor(&quot;5&quot;)"')
        ->call('goToCursor', '5')
        ->assertSet('cursor', '5')
        ->assertSeeHtml('wire:click="goToCursor(&quot;0&quot;)"')
        ->assertSeeHtml('wire:click="goToCursor(&quot;10&quot;)"');

    $numbered->assertSee('Showing 46 to 47 of 47 results')
        // What is not a page or a cursor changes nothing.
        ->call('goToPage', 'ten')
        ->assertSet('page', 10);
    $byCursor->call('goToCursor', ['5'])
        ->assertSet('cursor', '5');
});

it('shows in the gallery an empty state with a description and an icon, and one with only a title', function (): void {
    Livewire::test(GalleryStory::class, ['story' => 'table'])
        ->assertSee('No customers yet')
        ->assertSee('Customers you create will show up here.')
        ->assertSeeHtml((string) app(IconRenderer::class)->render(Icon::Users, IconSize::Large))
        ->assertSee('No records found.');
});
