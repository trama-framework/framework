<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Screen;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * A table with a title of its own, in the head of its frame, written by the
 * page that places it. Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('draws the title of a table in the head of its frame, in its skeleton and once it loaded, and none for a table with none', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class)->title('Customers <of Acme>'),
        $block->table(EventTable::class),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');
    $other = (string) load(lazyBlocksOf($html)[1])->json('components.0.effects.html');

    expect($html)->toMatch('#<div class="fi-ta-header">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->\s*)?<h2 class="fi-ta-header-heading">Customers &lt;of Acme&gt;</h2>#')
        ->and(substr_count($html, 'fi-ta-header-heading'))->toBe(1)
        ->and($loaded)->toMatch('#<div class="fi-ta-header">\s*(?:<!--\[if BLOCK\]><!\[endif\]-->\s*)?<h2 class="fi-ta-header-heading">Customers &lt;of Acme&gt;</h2>#')
        ->and($other)->not->toContain('fi-ta-header-heading');
});

it('keeps the title of a table that comes with its page, and of one in columns', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid([$block->table(CustomerTable::class)->title('Customers')->withPage()])->columns(1, from: Screen::Medium),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())->toContain('<h2 class="fi-ta-header-heading">Customers</h2>');
});
