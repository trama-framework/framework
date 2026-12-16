<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Layout\OwnedEventTable;

/*
 * A source is handed the context of the page that asks it: who is signed in,
 * the values of the address, and the record its rows are of. It reads them in
 * path() and in list(), the same in both. Against the demo API, the list of
 * the source faked: the demo API has no such address.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('hands a source the values of the address of its page, the record its rows are of and who is signed in, in path() and in list()', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(OwnedEventTable::class)->parent($block->record(CustomerSource::class, '1'))->withPage(),
    ]);

    Http::fake(['*/owners/*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 10, 'total_pages' => 0]]])]);

    // The block as its page mounts it, with the values of the address of that page. No page with a value in its
    // address can be registered yet, so a route of the test stands for one: it hands the block what its page would.
    Route::middleware('web')->get('/mounted/{id}', static fn (string $id): string => Blade::render('@livewire($name, $parameters)', [
        'name' => TableBlockComponent::NAME,
        'parameters' => ['panelClass' => LayoutPanel::class, 'pageClass' => ConfiguredLayoutPage::class, 'position' => 0, 'pageRoute' => 'layout/any', 'routeValues' => ['id' => $id]],
    ]));

    expect((string) $this->get('/mounted/acme')->assertOk()->getContent())->not->toContain('trama-block-failed');

    $asked = array_values(array_filter(
        array_map(static fn (array $call): Request => $call[0], Http::recorded()->all()),
        static fn (Request $request): bool => str_contains($request->url(), '/owners/'),
    ));

    expect($asked)->toHaveCount(1);

    parse_str((string) parse_url($asked[0]->url(), PHP_URL_QUERY), $query);

    // path(): the value of the address, and the customer the rows are of.
    expect(parse_url($asked[0]->url(), PHP_URL_PATH))->toBe('/owners/acme/customers/1/events')
        // list(): the same value, and the person the page was opened by.
        ->and($query['owned_by'] ?? null)->toBe('acme')
        ->and($query['seen_by'] ?? null)->toBe('ana@example.com');
});
