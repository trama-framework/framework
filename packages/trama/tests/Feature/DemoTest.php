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

it('opens every other page of the demo', function (string $address): void {
    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $this->get($address)->assertOk()->assertSee('trama-debug-bar');
})->with(['/admin', '/acme', '/admin/_trama/gallery/table']);

it('writes the support code of the request at the foot of the customers, in every environment, and nothing of the session', function (bool $debug): void {
    config()->set('app.debug', $debug);

    $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $token = app(PanelSessions::class)->of(app('request'), 'admin')?->token;
    $html = (string) $this->get('/admin/customers')->assertOk()->getContent();

    preg_match('#<p class="demo-support-code"[^>]*>(.*?)</p>#s', $html, $found);

    expect($token)->toBeString()
        ->and($found[1] ?? '')->toMatch('#Quote the support code <code>[0-9a-f]{32}</code>\.#')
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
