<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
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

    $this->get('/admin/customers')
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertSee('trama-debug-bar')
        ->assertSee('GET /admin/customers')
        ->assertSee('<td>api_call</td>', escape: false);
});

it('opens the customers of the demo in numbered pages, sortable by name and by email, at the page and the sort of the address', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $this->get('/admin/customers')
        ->assertOk()
        // The list opens on the customers that are not blocked: 57 of the 64.
        ->assertSee('Showing 1 to 25 of 57 results')
        ->assertSee('wire:click="sortBy(&quot;name&quot;)"', escape: false)
        ->assertSee('wire:click="sortBy(&quot;email&quot;)"', escape: false)
        ->assertDontSee('sortBy(&quot;group&quot;)', escape: false);

    $this->get('/admin/customers?page=3&sort=email&dir=desc')
        ->assertOk()
        ->assertSee('Showing 51 to 57 of 57 results')
        ->assertSee('aria-sort="descending"', escape: false)
        ->assertSee('Ada Dijkstra');
});

it('sorts the customers of the demo by another column from ascending, whatever the direction of the one before', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    preg_match('/wire:snapshot="([^"]+)"/', (string) $this->get('/admin/customers?sort=name&dir=desc')->getContent(), $found);

    $response = $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => html_entity_decode($found[1], ENT_QUOTES), 'updates' => (object) [], 'calls' => [['method' => 'sortBy', 'params' => ['email']]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    $state = json_decode($response->json('components.0.snapshot'), true)['data'];

    expect($state['sortedBy'])->toBe('email')
        ->and($state['sortedDescending'])->toBeFalse()
        ->and($response->json('components.0.effects.html'))->toContain('aria-sort="ascending"', 'ada.dijkstra@example.com');
});

it('opens the activity of the demo, a list by cursor, from the menu, with previous and next and no total', function (): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $first = (string) $this->get('/admin/activity')
        ->assertOk()
        ->assertSee('<h1 class="fi-header-heading">Activity</h1>', escape: false)
        ->assertSeeInOrder(['What happened', 'Customer', 'When'])
        ->assertSeeInOrder(['Alan Johnson was moved to another group.', 'Alan Johnson', '2026-12-25 12:00'])
        ->assertSee('fi-pagination fi-simple', escape: false)
        ->assertDontSee('Showing')
        ->assertDontSee('rel="prev"', escape: false)
        ->assertSee('trama-debug-bar')
        ->assertSee('/events')
        ->getContent();

    // Pages of 20, as its table says, and the menu leads to it.
    expect(substr_count($first, 'class="fi-ta-row"'))->toBe(20)
        ->and($first)->toMatch('#<a[^>]+href="[^"]*/admin/activity"#');

    preg_match('/rel="next" wire:click="goToCursor\(&quot;([^&]+)&quot;\)"/', $first, $found);

    $this->get('/admin/activity?cursor='.urlencode($found[1] ?? ''))
        ->assertOk()
        ->assertSee('rel="prev"', escape: false)
        ->assertSee('rel="next"', escape: false)
        ->assertDontSee('Alan Johnson was moved to another group.');
});

it('opens every other page of the demo', function (string $address): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $this->get($address)->assertOk()->assertSee('trama-debug-bar');
})->with(['/admin', '/acme', '/admin/_trama/gallery/table']);

it('writes the support code of the request at the foot of the sidebar of the customers, in every environment, and nothing of the session', function (bool $debug): void {
    config()->set('app.debug', $debug);

    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $token = app(PanelSessions::class)->of(app('request'), 'admin')?->token;
    $html = (string) $this->get('/admin/customers')->assertOk()->getContent();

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

    preg_match('/wire:snapshot="([^"]+)"/', (string) $this->get('/admin/customers')->getContent(), $found);

    $response = $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => html_entity_decode($found[1], ENT_QUOTES), 'updates' => (object) [], 'calls' => [['method' => '$refresh', 'params' => []]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    expect(json_encode($response->json()))->not->toContain('demo-support-code');
});
