<?php

declare(strict_types=1);

use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\TableAddress;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;
use Trama\Tests\Fixtures\Pages\GroupTable;
use Trama\Tests\Fixtures\Pages\PickyTable;

it('gives the first table of a page the plain names, and every other one its own name in front', function (): void {
    $address = new TableAddress;

    expect($address->prefixes(CustomerListPage::class, []))->toBe([])
        ->and($address->prefixes(CustomerListPage::class, [CustomerTable::class]))->toBe([''])
        ->and($address->prefixes(CustomerListPage::class, [CustomerTable::class, EventTable::class, GroupTable::class]))->toBe(['', 'event_', 'group_'])
        ->and($address->prefixes(CustomerListPage::class, [EventTable::class, CustomerTable::class]))->toBe(['', 'customer_']);
});

it('refuses two tables after the first that would use the same names, and says which', function (): void {
    expect(fn () => (new TableAddress)->prefixes(CustomerListPage::class, [GroupTable::class, PickyTable::class, EventTable::class, PickyTable::class]))
        ->toThrow(LogicException::class, 'The page ['.CustomerListPage::class.'] has two tables that would keep their page and their sort under the same names in its address, [picky_page] and the others: ['.PickyTable::class.']');
});

it('takes the values of one table out of a query, by its names alone', function (): void {
    $query = ['page' => '2', 'sort' => 'name', 'filter' => ['name' => 'ada'], 'size' => '50', 'event_page' => '5', 'event_cursor' => 'abc', 'event_dir' => 'desc', 'event_filter' => ['kind' => 'moved'], 'other' => 'x'];

    // The filters come grouped, as they are: each is read later, through its field.
    expect((new TableAddress)->of($query, ''))->toBe(['page' => '2', 'cursor' => null, 'sort' => 'name', 'dir' => null, 'filter' => ['name' => 'ada'], 'size' => '50'])
        ->and((new TableAddress)->of($query, 'event_'))->toBe(['page' => '5', 'cursor' => 'abc', 'sort' => null, 'dir' => 'desc', 'filter' => ['kind' => 'moved'], 'size' => null])
        ->and((new TableAddress)->of($query, 'group_'))->toBe(['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null, 'filter' => null, 'size' => null]);
});

it('reads a page only from a whole number from 1 up', function (mixed $value, ?int $page): void {
    expect((new TableAddress)->page($value))->toBe($page);
})->with([
    ['1', 1],
    ['25', 25],
    [3, 3],
    ['0', null],
    [0, null],
    ['-1', null],
    [-1, null],
    ['01', null],
    ['2.0', null],
    [2.0, null],
    ['2 ', null],
    ['two', null],
    ['', null],
    ['1e3', null],
    ['9999999999', null],
    [['2'], null],
    [true, null],
    [null, null],
]);

it('reads a cursor only from text', function (mixed $value, ?string $cursor): void {
    expect((new TableAddress)->cursor($value))->toBe($cursor);
})->with([
    ['eyJpZCI6MTAwfQ', 'eyJpZCI6MTAwfQ'],
    ['0', '0'],
    ['', null],
    [12, null],
    [['abc'], null],
    [null, null],
]);

it('reads a sort only from the name of a column the table shows as sortable', function (mixed $value, ?string $sort): void {
    $column = new ColumnFactory;

    expect((new TableAddress)->sort($value, [$column->text('name')->sortable(), $column->text('email'), $column->text('createdAt')->sortable()]))->toBe($sort);
})->with([
    ['name', 'name'],
    ['createdAt', 'createdAt'],
    ['email', null],
    ['created_at', null],
    ['Name', null],
    ['nothing', null],
    ['', null],
    [['name'], null],
    [null, null],
]);

it('reads a descending direction only from "desc"', function (mixed $value, bool $descending): void {
    expect((new TableAddress)->descending($value))->toBe($descending);
})->with([
    ['desc', true],
    ['asc', false],
    ['DESC', false],
    ['sideways', false],
    [['desc'], false],
    [true, false],
    [null, false],
]);

it('writes only what is not the way a table opens', function (): void {
    $address = new TableAddress;

    expect($address->write('', 1, null, null, false))->toBe(['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null])
        ->and($address->write('', 3, null, 'name', true))->toBe(['page' => '3', 'cursor' => null, 'sort' => 'name', 'dir' => 'desc'])
        ->and($address->write('', 3, null, 'name', false))->toBe(['page' => '3', 'cursor' => null, 'sort' => 'name', 'dir' => null])
        // A direction says nothing without a column, and a page number says nothing next to a cursor.
        ->and($address->write('', 1, null, null, true))->toBe(['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null])
        ->and($address->write('event_', 4, 'abc', null, false))->toBe(['event_page' => null, 'event_cursor' => 'abc', 'event_sort' => null, 'event_dir' => null]);
});
