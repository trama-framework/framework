<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Auth\PanelSessions;

/*
 * The panels of the demo application, as they are written there, opened
 * against the demo API: every screen of the demo answers, with the debug
 * panel each of them names. The browser tests open the same screens; these
 * run with every "make check", so a page of the demo that fails to draw
 * fails the check.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    // The logo and the fonts of the theme of the demo are files of the demo application.
    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));

    // The views of the demo, as the demo application finds them.
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(AdminPanel::routes());
    Route::middleware('web')->group(AcmePanel::routes());
});

it('opens the customers of the demo, with the debug panel at the foot', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // The page, and the table once it loaded: the call to the API is in the entry of that load.
    expect(seen('/admin/customers'))->toContain('Ada Lovelace', 'trama-debug-bar', 'GET /admin/customers', '<td>api_call</td>');
});

it('opens the customers of the demo in numbered pages, sortable by name and by email, at the page and the sort of the address', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // The list opens on the customers that are not blocked: 57 of the 64.
    expect(seen('/admin/customers'))->toContain('Showing 1 to 25 of 57 results', 'wire:click="sortBy(&quot;name&quot;)"', 'wire:click="sortBy(&quot;email&quot;)"')
        ->not->toContain('sortBy(&quot;group&quot;)');

    expect(seen('/admin/customers?page=3&sort=email&dir=desc'))->toContain('Showing 51 to 57 of 57 results', 'aria-sort="descending"', 'Ada Dijkstra');
});

it('sorts the customers of the demo by another column from ascending, whatever the direction of the one before', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $table = loadedBlocksOf('/admin/customers?sort=name&dir=desc')[0];

    $response = $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $table, 'updates' => (object) [], 'calls' => [['method' => 'sortBy', 'params' => ['email']]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    $state = json_decode($response->json('components.0.snapshot'), true)['data'];

    expect($state['sortedBy'])->toBe('email')
        ->and($state['sortedDescending'])->toBeFalse()
        ->and($response->json('components.0.effects.html'))->toContain('aria-sort="ascending"', 'ada.dijkstra@example.com');
});

it('opens the activity of the demo, a list by cursor, from the menu, with previous and next and no total', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $first = seen('/admin/activity');

    expect($first)->toContain('<h1 class="fi-header-heading">Activity</h1>', 'fi-pagination fi-simple', 'trama-debug-bar', '/events')
        ->toMatch('#What happened.*Customer.*When#s')
        ->toMatch('#Alan Johnson was moved to another group\..*Alan Johnson.*Dec 25, 2026, 12:00#s')
        ->not->toContain('Showing', 'rel="prev"');

    // Pages of 20, as its table says, and the menu leads to it.
    expect(substr_count($first, 'class="fi-ta-row" wire:key='))->toBe(20)
        ->and($first)->toMatch('#<a[^>]+href="[^"]*/admin/activity"#');

    preg_match('/rel="next" wire:click="goToCursor\(&quot;([^&]+)&quot;\)"/', $first, $found);

    expect(seen('/admin/activity?cursor='.urlencode($found[1] ?? '')))->toContain('rel="prev"', 'rel="next"')
        ->not->toContain('Alan Johnson was moved to another group.');
});

it('opens every other page of the demo', function (string $address): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $this->get($address)->assertOk()->assertSee('trama-debug-bar');
})->with(['/admin', '/acme', '/admin/_trama/gallery/table']);

it('writes the support code of the request at the foot of the sidebar of the customers, in every environment, and nothing of the session', function (bool $debug): void {
    config()->set('app.debug', $debug);

    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $token = app(PanelSessions::class)->of(app('request'), 'admin')?->token;
    $html = seen('/admin/customers');

    preg_match('#<p class="demo-support-code"[^>]*>(.*?)</p>#s', $html, $found);

    expect($token)->toBeString()
        ->and($found[1] ?? '')->toMatch('#Quote the support code <code>[0-9a-f]{32}</code>#')
        // Under the menu, inside the sidebar, and no longer at the foot of the page.
        ->and(preg_match('#</nav>\s*<div class="trama-sidebar-footer"><div class="trama-sidebar-footer-item"><style>#', $html))->toBe(1)
        ->and(substr_count($html, 'demo-support-code"'))->toBe(1)
        ->and(strpos($html, 'class="demo-support-code"'))->toBeLessThan(strpos($html, 'id="fi-main-content"'))
        ->and($found[1] ?? '')->not->toContain($token, 'Ana', 'ana@example.com')
        // And the token is nowhere on the page.
        ->and($html)->not->toContain((string) $token);
})->with(['in debug mode' => true, 'outside debug mode' => false]);

it('writes no support code for the update of a block', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $table = loadedBlocksOf('/admin/customers')[0];

    $response = $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $table, 'updates' => (object) [], 'calls' => [['method' => '$refresh', 'params' => []]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    expect(json_encode($response->json()))->not->toContain('demo-support-code');
});

it('opens the page of a customer of the demo from a row of the list: its display, its actions and its form, read once', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // Each row of the list is a link to the page of its customer, which a plain click opens over the list.
    expect(seen('/admin/customers'))->toContain('href="/admin/customers/1"', 'href="/admin/customers/2"', 'data-trama-over="');

    Http::fake(['*/nothing-is-faked' => Http::response()]);

    $page = seen('/admin/customers/1');
    $read = array_filter(Http::recorded()->all(), static fn (array $call): bool => str_ends_with($call[0]->url(), '/customers/1'));

    expect($page)->toContain('Customer 1', 'Ada Lovelace', 'ada.lovelace@example.com', 'Retail', 'Active', 'Block', 'Edit', 'class="trama-form"', 'id="form2-name"', 'id="form2-email"', 'Save', 'Cancel')
        ->and($read)->toHaveCount(1);
});
