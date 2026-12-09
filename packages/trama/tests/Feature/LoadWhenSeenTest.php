<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Exceptions\MethodNotFoundException;
use Trama\Record\RequestRecord;
use Trama\Record\TramaMethodCall;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * Every block loads when it is seen: the page draws without it, with its
 * skeleton in its place, and it loads in a request of its own when it enters
 * the visible area, guarded by the route its page was drawn on. A block in
 * sight when the page opens asks at once (see the browser tests). A block
 * written with ->withPage() comes ready with its page. Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** @return list<string> the text of each cell of the header of the tables drawn */
function headersDrawn(string $html): array
{
    preg_match_all('#<th scope="col"[^>]*class="fi-ta-header-cell[^"]*"[^>]*>(.*?)</th>#s', $html, $found);

    return array_map(static fn (string $cell): string => trim(html_entity_decode(strip_tags($cell), ENT_QUOTES)), $found[1]);
}

it('draws the page without a table: its real header, grey rows as many as its page size, and nothing asked of its API', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe([])
        ->and(lazyBlocksOf($html))->toHaveCount(1)
        ->and(headersDrawn($html))->toBe(['Description', 'Customer'])
        // EventTable shows 10 records a page.
        ->and(substr_count($html, '<tr class="fi-ta-row">'))->toBe(10)
        ->and(substr_count($html, '<span class="trama-skeleton-bar">&nbsp;</span>'))->toBe(20 + 1)
        ->and($html)->toContain('aria-busy="true"', '<span class="fi-sr-only" role="status">Loading</span>')
        ->not->toContain('wire:click');
});

it('draws a sortable column of a table that loads when seen with its arrow, as it will be, and nothing that sorts', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(headersDrawn($html))->toBe(['Name', 'City', 'Group'])
        ->and($html)->toContain('<span class="fi-ta-header-cell-sort-btn">Name')
        ->not->toContain('sortBy');
});

it('loads a table in a request of its own, with the records of its source', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    $lazy = lazyBlocksOf((string) $this->get('/layout/any')->getContent());
    $paths = pathsAskedFromHere();

    $html = (string) load($lazy[0])->json('components.0.effects.html');

    expect($paths->getArrayCopy())->toBe(['/events'])
        ->and(headersDrawn($html))->toBe(['Description', 'Customer'])
        ->and($html)->not->toContain('trama-skeleton')
        ->and(substr_count($html, 'class="fi-ta-row"'))->toBe(10);
});

it('loads a table at the page, the sort and the filters of the address its page opened with', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)]);

    $lazy = lazyBlocksOf((string) $this->get('/layout/any?page=2&sort=name&dir=desc')->getContent());
    $calls = callsFromHere();

    load($lazy[0]);

    expect($calls->getArrayCopy()[0][0])->toBe('/customers')
        ->and($calls->getArrayCopy()[0][1])->toMatchArray(['page' => '2', 'order_by' => 'name', 'order_dir' => 'desc']);
});

it('draws the labels of a display as they will be, a grey bar of the size of each value, and asks nothing of its API', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(function (DisplayFactory $display, ?Customer $customer): array {
            config()->set('called-with', [...config('called-with', []), $customer?->id]);

            return [
                $display->value('Name', $customer?->name)->size(Size::Large),
                $display->value('Email', $customer?->email),
            ];
        })->record(CustomerSource::class, '1'),
    ]);

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe([])
        ->and(config('called-with'))->toBe([null])
        ->and($html)->toMatch('#<dt class="trama-display-label">Name</dt>\s*<dd class="trama-display-text trama-display-size-large[^"]*"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></dd>#')
        ->toMatch('#<dt class="trama-display-label">Email</dt>\s*<dd class="trama-display-text trama-display-size-medium[^"]*"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></dd>#')
        ->toMatch('#class="trama-display trama-skeleton"\s+aria-busy="true"#');

    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    expect(valuesDrawn($loaded))->toBe([
        'Name' => ['trama-display-size-large trama-display-weight-normal trama-display-color-default', 'Ada Lovelace'],
        'Email' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'ada.lovelace@example.com'],
    ])
        // Called with null once, for the skeleton, and with the record once it loaded: never with null otherwise.
        ->and(config('called-with'))->toBe([null, '1']);
});

it('never calls a display that comes with its page with null', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(function (DisplayFactory $display, ?Customer $customer): array {
            config()->set('called-with', [...config('called-with', []), $customer?->id]);

            return [$display->value('Name', $customer?->name)];
        })->record(CustomerSource::class, '1')->withPage(),
    ]);

    $this->get('/layout/any')->assertOk();

    expect(config('called-with'))->toBe(['1']);
});

it('refuses a display whose function does not take null for its record when the page opens, naming the page, and asks nothing', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('Name', $customer->name)])->record(CustomerSource::class, '1'),
    ]);

    $paths = pathsAskedFromHere();

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class.'] has a display whose function does not take null for its record. A display loads when it is seen, and its skeleton is drawn meanwhile by calling it with null: type the record ?'.Customer::class.' and read it with ?->, or write ->withPage() on the display for it to come ready with its page.')
        ->and($paths->getArrayCopy())->toBe([]);
});

it('takes a display whose function types no record, or takes none, and one that does not take null when it comes with its page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, $customer): array => [$display->value('Name', $customer?->name)])->record(CustomerSource::class, '1'),
        $block->display(fn (DisplayFactory $display): array => [$display->value('Fixed', 'Always')])->record(CustomerSource::class, '1'),
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('Name', $customer->name)])->record(CustomerSource::class, '1')->withPage(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(lazyBlocksOf($html))->toHaveCount(2)
        ->and(valuesDrawn($html)['Name'][1])->toBe('Ada Lovelace');
});

it('brings everything inside an organiser written ->withPage() with the page, and loads every other block on its own', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class)->withPage(),
        $block->section('With the page', [
            $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('Second', $customer->name)])->record(CustomerSource::class, '2'),
        ])->withPage(),
        $block->section('Apart', [
            $block->columns([
                $block->table(EventTable::class),
                $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->value('Name', $customer?->name)])->record(CustomerSource::class, '1'),
            ]),
        ]),
    ]);

    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $lazy = lazyBlocksOf($html);

    expect($paths->getArrayCopy())->toBe(['/customers', '/customers/2'])
        ->and($lazy)->toHaveCount(2)
        ->and(snapshotsOf($html))->toHaveCount(4)
        // Each one loads by itself.
        ->and(headersDrawn((string) load($lazy[0])->json('components.0.effects.html')))->toBe(['Description', 'Customer'])
        ->and(valuesDrawn((string) load($lazy[1])->json('components.0.effects.html')))->toHaveKey('Name');
});

it('is guarded, when it loads, by the route its page was drawn on, kept signed in its skeleton', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    // Ana may delete customers: both routes of the page let her in.
    $guarded = lazyBlocksOf((string) $this->get('/layout/guarded')->assertOk()->getContent())[0];
    $open = lazyBlocksOf((string) $this->get('/layout/any')->assertOk()->getContent())[0];

    // Now Rui is signed in, in the same browser. He may not delete customers.
    $this->post('/layout/logout')->assertRedirect();
    $this->post('/layout/login', ['email' => 'rui@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $paths = pathsAskedFromHere();

    expect((string) load($guarded)->json('components.0.effects.html'))->toContain('You have no access to this.')
        ->and($paths->getArrayCopy())->toBe([])
        ->and(json_decode((string) load($guarded)->json('components.0.snapshot'), true)['data']['pageRoute'])->toBe('layout/guarded')
        ->and(headersDrawn((string) load($open)->json('components.0.effects.html')))->toBe(['Description', 'Customer']);
});

it('sends the person to sign in when the session ended before the block loads', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    $lazy = lazyBlocksOf((string) $this->get('/layout/any')->getContent())[0];

    $this->post('/layout/logout')->assertRedirect();

    expect(load($lazy)->json('components.0.effects.redirect'))->toBe('http://localhost/layout/login?redirectTo=%2Flayout%2Fany');
});

it('is an entry of its own in the debug panel, as an update of a block: load()', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    $lazy = lazyBlocksOf((string) $this->get('/layout/any')->getContent())[0];

    config()->set('footers', []);

    $entry = entryOfTheUpdate(load($lazy));

    /** @var list<RequestRecord> $records */
    $records = config('footers');

    expect($records)->toHaveCount(1)
        ->and($records[0]->block)->toBe(EventTable::class)
        ->and($records[0]->asked)->toEqual(new TramaMethodCall('load', []))
        ->and(array_map(static fn ($call): string => $call->path, $records[0]->apiCalls))->toBe(['/events'])
        ->and($entry)->toContain('Update of EventTable: load()');
});

it('is not in the record of its page: the page asked nothing for it', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)->withPage(), $block->table(EventTable::class)]);
    config()->set('footers', []);

    $this->get('/layout/any')->assertOk();

    /** @var list<RequestRecord> $records */
    $records = config('footers');

    expect(array_map(static fn ($run): string => $run->block, $records[0]->blocks))->toBe([CustomerTable::class]);
});

it('does not draw its skeleton when the browser asks for it: that is not a method of the block', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)]);

    $table = snapshotsOf((string) $this->get('/layout/any')->getContent())[0];

    expect(fn () => $this->withoutExceptionHandling()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $table, 'updates' => (object) [], 'calls' => [['method' => 'placeholder', 'params' => [['panelClass' => LayoutPanel::class, 'pageClass' => ConfiguredLayoutPage::class, 'tableClass' => CustomerTable::class]]]]]],
    ], ['X-Livewire' => '1']))->toThrow(MethodNotFoundException::class, 'Unable to call component method. Public method [placeholder] not found on component');
});
