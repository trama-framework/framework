<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * The simple pieces of a page: a text, an icon, an image and a list, drawn
 * with the page where they are written, among blocks, in columns and in
 * sections. They read nothing and keep nothing.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

it('draws a text, an icon, an image and a list with the page, escaped, in the order written, among the blocks', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->text('Read <this> first.')->color(Color::Muted),
        $block->section('Steps', [
            $block->list(['Add <the> workshop', 'Name who runs it'])->ordered(),
            $block->list(['A loom', 'A shuttle']),
        ]),
        $block->columns([
            $block->icon(Icon::Sparkles)->label('New'),
            $block->image('https://pictures.example.com/acme.png', 'The logo of Acme')->size(Size::Small),
        ]),
        $block->table(CustomerTable::class),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain(
        '<p class="trama-piece-text trama-display-color-muted">Read &lt;this&gt; first.</p>',
        '<ol class="trama-piece-list trama-piece-list-ordered"><li>Add &lt;the&gt; workshop</li><li>Name who runs it</li></ol>',
        '<ul class="trama-piece-list trama-piece-list-bulleted"><li>A loom</li><li>A shuttle</li></ul>',
        '<span class="fi-sr-only">New</span>',
        '<img class="trama-picture trama-picture-small" src="https://pictures.example.com/acme.png" alt="The logo of Acme" loading="lazy">',
    )
        ->toMatch('#<div class="trama-piece-icon trama-display-color-muted"><svg class="fi-icon fi-size-lg"#')
        // The table keeps its place and its names: the pieces are not counted among the blocks that draw something.
        ->and(lazyBlocksOf($html))->toHaveCount(1)
        ->and($html)->toContain('wire:key="block-0"');
});

it('refuses a list with no item, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [$block->list([])]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('The page ['.ConfiguredLayoutPage::class."] has a list with no item. A list has at least one: \$block->list(['...']).");
});

it('refuses a piece of a page inside a display, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$block->text('A note')])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class.'] holds a text, a piece of a page. Inside a display, columns and sections hold values, $display->value(...): place the text on the page, beside the display.');
});
