<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\DataContext;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;

/*
 * A display whose record is not there shows the empty state its page wrote
 * for it, as a table with no records does; without one, it fails as before.
 * Against the demo API, where customer 999 does not exist.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('shows the empty state its page wrote when the source does not find the record: its title, its description and its icon, and no "Try again"', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])
            ->record(CustomerSource::class, '999')
            ->emptyState(fn (EmptyStateFactory $emptyState, DataContext $context): object => $emptyState->title('No customer here', fn (TitleStyle $title) => $title->icon(Icon::User)->description('It may have been removed.')))
            ->withPage(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('class="trama-block-empty"', '<h2 class="fi-empty-state-heading">No customer here</h2>', '<p class="fi-empty-state-description">It may have been removed.</p>', 'fi-empty-state-icon-bg')
        ->not->toContain('trama-block-failed', 'trama-display-label');
});

it('fails as before when the page wrote no empty state, and draws the record when it is there', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])->record(CustomerSource::class, '999')->withPage(),
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])
            ->record(CustomerSource::class, '1')
            ->emptyState(fn (EmptyStateFactory $emptyState): object => $emptyState->title('No customer here'))
            ->withPage(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain('trama-block-failed', 'Ada Lovelace')->not->toContain('No customer here');
});

it('keeps failing for any other error of the API, with an empty state written', function (): void {
    Http::fake(['*/customers/1*' => Http::response(['message' => 'Not for you.'], 403)]);
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])
            ->record(CustomerSource::class, '1')
            ->emptyState(fn (EmptyStateFactory $emptyState): object => $emptyState->title('No customer here'))
            ->withPage(),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    expect($html)->toContain('trama-block-failed')->not->toContain('No customer here');
});
