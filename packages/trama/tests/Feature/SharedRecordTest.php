<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\DataContext;
use Trama\Screen\Display\DisplayFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * A record is a reference, read once for every block that uses it: the blocks
 * of a reference wait, as their skeletons, until the first is seen, and then
 * load together, in one request, where the record is read once. A failure is
 * said by each, and "Try again" on any asks again for all. Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // Two displays and a table of one customer.
    config()->set('layout-blocks', static function ($block): array {
        $customer = $block->record(CustomerSource::class, '1');

        return [
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record($customer),
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->email)->label('Email')])->record($customer),
            $block->table(EventTable::class)->parent($customer),
        ];
    });
});

/** The calls the demo API received at a path, the ones not faked going through to it. */
function callsTo(string $path): int
{
    return count(array_filter(Http::recorded()->all(), static fn (array $call): bool => parse_url($call[0]->url(), PHP_URL_PATH) === $path));
}

it('draws the blocks of a reference as their skeletons, waiting for the first to be seen, and asks nothing', function (): void {
    Http::fake(['*/nothing-is-faked' => Http::response()]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $waiting = waitingBlocksOf($html);

    expect($waiting)->toHaveCount(3)
        ->and(array_unique(array_column($waiting, 'event')))->toHaveCount(1)
        ->and(lazyBlocksOf($html))->toBe([])
        ->and(substr_count($html, 'trama-skeleton'))->toBeGreaterThanOrEqual(3)
        ->and($html)->toContain('Name', 'Email')
        ->and(callsTo('/customers/1'))->toBe(0);
});

it('loads the blocks of a reference together, in one request, reading the record once for all of them', function (): void {
    Http::fake(['*/nothing-is-faked' => Http::response()]);

    $loaded = loadTogether(waitingBlocksOf((string) $this->get('/layout/any')->getContent()))->assertOk()->json('components');
    $drawn = implode('', array_map(static fn (array $component): string => (string) ($component['effects']['html'] ?? ''), $loaded));

    expect($loaded)->toHaveCount(3)
        ->and($drawn)->toContain('Ada Lovelace', 'ada.lovelace@example.com')
        ->and($drawn)->not->toContain('trama-block-failed')
        ->and(callsTo('/customers/1'))->toBe(1)
        ->and(callsTo('/events'))->toBe(1);
});

it('gives the record to the table as the parent of its rows', function (): void {
    Http::fake(['*/nothing-is-faked' => Http::response()]);

    loadTogether(waitingBlocksOf((string) $this->get('/layout/any')->getContent()))->assertOk();

    // The events were asked after the customer, and the customer once.
    $paths = array_map(static fn (array $call): string => (string) parse_url($call[0]->url(), PHP_URL_PATH), Http::recorded()->all());

    expect(array_values(array_intersect($paths, ['/customers/1', '/events'])))->toBe(['/customers/1', '/events']);
});

it('says the failure in every block of the reference, and asks again for all with "Try again" on any', function (): void {
    $failing = true;
    Http::fake(['*/customers/1' => function (Request $request) use (&$failing) {
        return $failing ? Http::response(['title' => 'Not for this person'], 403) : null;
    }]);

    $waiting = waitingBlocksOf((string) $this->get('/layout/any')->getContent());
    $failed = loadTogether($waiting)->assertOk()->json('components');

    foreach ($failed as $component) {
        expect((string) $component['effects']['html'])->toContain('trama-block-failed', "Livewire.dispatch('".$waiting[0]['event']."')");
    }

    expect(callsTo('/customers/1'))->toBe(1);

    // "Try again" on any: every block of the reference asks again, together, with the state each kept.
    $failing = false;
    $again = loadTogether(array_map(static fn (array $component, array $block): array => ['snapshot' => $component['snapshot'], 'event' => $block['event']], $failed, $waiting))->assertOk()->json('components');
    $drawn = implode('', array_map(static fn (array $component): string => (string) ($component['effects']['html'] ?? ''), $again));

    expect($drawn)->toContain('Ada Lovelace', 'ada.lovelace@example.com')->not->toContain('trama-block-failed')
        ->and(callsTo('/customers/1'))->toBe(2);
});

it('gives a value of the address by its name, and refuses a name its route does not have', function (): void {
    $context = new DataContext(null, routeValues: ['owner' => 'acme', 'name' => 'loom']);

    expect($context->route('owner').'/'.$context->route('name'))->toBe('acme/loom')
        ->and(fn () => $context->route('branch'))->toThrow(LogicException::class, 'The address of the page has no value named [branch]. Its route names: owner, name. Write the name as the route of the page writes it between braces.');
});
