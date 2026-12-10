<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Record\RequestRecord;
use Trama\Record\TramaMethodCall;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\SizedTable;
use Trama\Tests\Fixtures\Configured\SmallPagesSource;

/*
 * A table may let the person choose the size of a page: a select at its
 * foot, before the line that says what is shown. The choice is in the
 * address, as the page and the sort are. Against the demo API: 64 customers
 * and 3 groups.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * The select of the sizes of one table of a page: its options and the one chosen.
 *
 * @return array{sizes: list<string>, chosen: ?string}
 */
function sizesDrawn(string $html, string $id = 'size'): array
{
    preg_match('#<select id="'.preg_quote($id, '#').'"[^>]*>(.*?)</select>#s', $html, $select);
    preg_match_all('#<option value="(\d+)"( selected)?#', $select[1] ?? '', $options, PREG_SET_ORDER);

    $chosen = null;

    foreach ($options as $option) {
        if (($option[2] ?? '') !== '') {
            $chosen = $option[1];
        }
    }

    return ['sizes' => array_column($options, 1), 'chosen' => $chosen];
}

/** The size of a page each call to the customers asked for. */
function sizesAskedOfTheCustomers(ArrayObject $calls): array
{
    return array_values(array_map(static fn (array $call): ?string => $call[1]['page_size'] ?? null, array_filter($calls->getArrayCopy(), static fn (array $call): bool => $call[0] === '/customers')));
}

it('draws a select of the sizes at the foot of the table, before the line that says what is shown, with the size of the table chosen', function (): void {
    $calls = callsFromHere();
    $html = (string) $this->get('/configured/sized')->assertOk()->getContent();

    expect(sizesDrawn($html))->toBe(['sizes' => ['10', '25', '50'], 'chosen' => '10'])
        ->and(sizesDrawn($html, 'sized_twin_size'))->toBe(['sizes' => ['2', '3'], 'chosen' => '2'])
        // How many, then which ones: the select, then the line, in one place of the pagination.
        ->and($html)->toMatch('#<div class="trama-pagination-summary"><label class="trama-pagination-size"><span class="trama-pagination-size-label">Per page</span><span class="fi-input-wrp"><select id="size"[^>]*>.*?</select></span></label>(?:<!--\[if BLOCK\]><!\[endif\]-->)?<span class="fi-pagination-overview">Showing 1 to 10 of 64 results</span>#s')
        ->toContain('wire:change="changeSize($event.target.value)"')
        ->and(sizesAskedOfTheCustomers($calls))->toBe(['10', '2']);
});

it('reads the size from the address, under the names of each table, and only a size the table declares', function (string $query, string $customers, string $groups): void {
    $calls = callsFromHere();
    $html = (string) $this->get('/configured/sized?'.$query)->assertOk()->getContent();

    expect(sizesDrawn($html)['chosen'])->toBe($customers)
        ->and(sizesDrawn($html, 'sized_twin_size')['chosen'])->toBe($groups)
        ->and(sizesAskedOfTheCustomers($calls))->toBe([$customers, $groups]);
})->with([
    'a size of the first table' => ['size=50', '50', '2'],
    'a size of the second table' => ['sized_twin_size=3', '10', '3'],
    'a size the table does not declare' => ['size=30', '10', '2'],
    'something that is not a size' => ['size=lots', '10', '2'],
    'the size of the other table, under its own name' => ['size=3', '10', '2'],
]);

it('keeps in its state no size when the address says the size the table gives', function (): void {
    $state = json_decode(blocksOfThePage((string) $this->get('/configured/sized?size=10')->getContent())[0], true)['data'];

    expect($state['size'])->toBeNull();
});

it('changes the size from the first page, with the sort and the filters as they were, and writes it in the address', function (): void {
    $table = blocksOfThePage((string) $this->get('/configured/sized?page=3&sort=name&dir=desc&filter[name]=a')->getContent())[0];
    $calls = callsFromHere();

    $response = onTheTable($table, 'changeSize', '25');

    expect($calls->getArrayCopy()[0][1])->toMatchArray(['page' => '1', 'page_size' => '25', 'order_by' => 'name', 'order_dir' => 'desc', 'name' => 'a'])
        ->and(addressOf($response))->toMatchArray(['page' => null, 'size' => '25', 'sort' => 'name', 'dir' => 'desc'])
        ->and(sizesDrawn((string) $response->json('components.0.effects.html'))['chosen'])->toBe('25');

    // Back to the size the table gives: it is taken out of the address.
    $back = onTheTable($response->json('components.0.snapshot'), 'changeSize', '10');

    expect(addressOf($back))->toMatchArray(['size' => null])
        ->and(json_decode($back->json('components.0.snapshot'), true)['data']['size'])->toBeNull();
});

it('changes nothing for a size the table does not declare', function (mixed $size): void {
    $table = blocksOfThePage((string) $this->get('/configured/sized?page=2')->getContent())[0];
    $calls = callsFromHere();

    $response = onTheTable($table, 'changeSize', $size);

    expect(json_decode($response->json('components.0.snapshot'), true)['data'])->toMatchArray(['size' => null, 'page' => 2])
        ->and(sizesAskedOfTheCustomers($calls))->toBe(['10']);
})->with([['30'], ['0'], ['-10'], ['ten'], [null], [[50]]]);

it('notes the size asked in the record of the update, as a method of Trama', function (): void {
    $table = blocksOfThePage((string) $this->get('/configured/sized')->getContent())[0];
    config()->set('footers', []);

    onTheTable($table, 'changeSize', '50');

    /** @var list<RequestRecord> $records */
    $records = config('footers');

    expect(end($records)->asked)->toEqual(new TramaMethodCall('changeSize', ['"50"']));
});

it('draws no select and reads no size for a table with no controls of its pages', function (): void {
    config()->set('sized-table', static function (TableConfig $config): TableConfig {
        $config->request->pageSize(10);
        $config->pagination->sizes([10, 25])->withoutControls();

        return $config;
    });

    $calls = callsFromHere();
    $html = (string) $this->get('/configured/sized?size=25')->assertOk()->getContent();

    expect(sizesDrawn($html)['sizes'])->toBe([])
        ->and(sizesAskedOfTheCustomers($calls))->toBe(['10', '2']);
});

it('draws no select for a table that declares no sizes', function (): void {
    config()->set('sized-table', static fn (TableConfig $config): TableConfig => $config);

    expect((string) $this->get('/configured/sized')->assertOk()->getContent())->not->toContain('<select id="size"');
});

it('refuses a table whose size is not one of its sizes, naming it, before anything is asked', function (): void {
    config()->set('sized-table', static function (TableConfig $config): TableConfig {
        $config->request->pageSize(30);
        $config->pagination->sizes([10, 25, 50]);

        return $config;
    });

    $calls = callsFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/configured/sized'))?->getMessage())
        ->toBe('The table ['.SizedTable::class.'] has a page of 30 records, which is not one of the sizes a person may choose (10, 25, 50). Write it among them in $config->pagination->sizes([...]).')
        ->and($calls->getArrayCopy())->toBe([]);
});

it('sends the size of a page as it is given, larger than its source asks by itself, and checks it against nothing', function (): void {
    config()->set('sized-source', SmallPagesSource::class);
    config()->set('sized-table', static function (TableConfig $config): TableConfig {
        $config->request->pageSize(5);
        $config->pagination->sizes([5, 7, 10, 20]);

        return $config;
    });
    $calls = callsFromHere();

    $this->get('/configured/sized?size=20')->assertOk();

    expect($calls->getArrayCopy()[0][1])->toMatchArray(['page_size' => '20']);
});

it('refuses sizes that are none, or not whole numbers from 1 up, naming the table', function (array $sizes, string $because): void {
    config()->set('sized-table', static function (TableConfig $config) use ($sizes): TableConfig {
        $config->pagination->sizes($sizes);

        return $config;
    });

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/configured/sized'))?->getMessage())
        ->toBe('The table ['.SizedTable::class.'] wrote a choice that makes no sense in config(): '.$because);
})->with([
    'none' => [[], 'The sizes a person may choose are at least one, and it was given none.'],
    'nothing' => [[0, 25], 'A size a person may choose is a whole number of at least 1 record, and it was given [0].'],
    'a text' => [['25'], "A size a person may choose is a whole number of at least 1 record, and it was given ['25']."],
]);
