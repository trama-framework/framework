<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Exceptions\MethodNotFoundException;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\TableFilters;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * How a block looks while it works and where it stands: busy while a request
 * of it is on its way, and flush in a section that holds it so. The browser
 * tests see the bar and the timing; here, what the page writes for them.
 * Against the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('draws a flush section with its class, and a section that is not flush with none', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->table(CustomerTable::class)])->title('Flush')->flush(),
        $block->section([$block->table(EventTable::class)])->title('Framed'),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('<section class="fi-section fi-section-has-header trama-section trama-section-flush">', '<section class="fi-section fi-section-has-header trama-section">')
        ->and(substr_count($html, 'trama-section-flush'))->toBe(1);
});

it('keeps flush when a section comes with its page, and comes with its page when it is flush', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->section([$block->table(CustomerTable::class)])->title('Both')->flush()->withPage(),
        $block->section([$block->table(EventTable::class)])->title('Both, the other way')->withPage()->flush(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(substr_count($html, 'trama-section-flush'))->toBe(2)
        ->and(lazyBlocksOf($html))->toBe([]);
});

it('asks a block that has not loaded yet nothing but to load', function (string $method): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)]);

    $skeleton = lazyBlocksOf((string) $this->get('/layout/any')->getContent())[0]['snapshot'];

    expect(fn () => $this->withoutExceptionHandling()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $skeleton, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => ['name']]]]],
    ], ['X-Livewire' => '1']))->toThrow(MethodNotFoundException::class, "Public method [{$method}] not found on component");
})->with(['sortBy', '$refresh', 'goToPage']);

it('draws no "Clear" in a row of selects that come with their first option chosen and apply as they change', function (bool $onChange, bool $everyOneChosen, bool $clear): void {
    $field = new FieldFactory;
    $filters = [
        $field->select('repository')->options(['acme/loom' => 'acme/loom', 'acme/warp' => 'acme/warp'])->selectedFirst(),
        $everyOneChosen ? $field->select('kind')->options(['a' => 'A'])->selectedFirst() : $field->select('kind')->options(['a' => 'A']),
    ];

    $row = app(TableFilters::class)->viewData($filters, ['repository' => 'acme/warp', 'kind' => 'a'], '', 'applyFilters', [], new ServerCall('clearFilters'), $onChange);

    expect($row?->clear !== null)->toBe($clear);
})->with([
    'applied as they change, every one chosen first' => [true, true, false],
    'applied as they change, one not chosen first' => [true, false, true],
    'applied on the button, every one chosen first' => [false, true, true],
]);
