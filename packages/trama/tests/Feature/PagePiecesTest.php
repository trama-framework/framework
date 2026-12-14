<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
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
        $block->section([
            $block->list(['Add <the> workshop', 'Name who runs it'])->ordered(),
            $block->list(['A loom', 'A shuttle']),
        ])->title('Steps'),
        $block->grid([
            $block->icon(Icon::Sparkles)->label('New', fn (LabelStyle $label) => $label->hide()),
            $block->image('https://pictures.example.com/acme.png', 'The logo of Acme')->size(Size::Small),
        ])->columns(2, from: Screen::Medium),
        $block->table(CustomerTable::class),
    ]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect($html)->toContain(
        '<p class="trama-piece-text trama-display-color-muted">Read &lt;this&gt; first.</p>',
        '<ol class="trama-piece-list trama-piece-list-ordered"><li>Add &lt;the&gt; workshop</li><li>Name who runs it</li></ol>',
        '<ul class="trama-piece-list trama-piece-list-bulleted"><li>A loom</li><li>A shuttle</li></ul>',
        '<dt class="trama-display-label fi-sr-only">New</dt>',
        '<img class="trama-picture trama-loading trama-picture-small" src="https://pictures.example.com/acme.png" alt="The logo of Acme" loading="lazy">',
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

it('refuses a list of a page inside a display, naming the page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$block->list(['A note'])])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())
        ->toBe('A display of the page ['.ConfiguredLayoutPage::class.'] holds a list, a piece of a page. Inside a display, sections, rows and stacks hold the pieces of the display: place the list on the page, beside the display.');
});

it('draws the pieces of a display among the others, a separator as a line across, and code with its label hidden', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->text($customer?->name)->label('Name'),
            $display->separator(),
            $display->badge('Gold <client>', Color::Warning),
            $display->code('{"id": 1}')->label('Payload', fn (LabelStyle $label) => $label->hide()),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toMatch('#Ada Lovelace.*<hr class="trama-piece-separator">.*<div class="trama-display-piece"><span class="trama-badge trama-badge-warning trama-piece-badge" title="Gold &lt;client&gt;">Gold &lt;client&gt;</span></div>#s')
        ->toContain('<dt class="trama-display-label fi-sr-only">Payload</dt>');
});

it('refuses newLine() alone on a page and in a display: each stacks what it holds', function (Closure $blocks, string $message): void {
    config()->set('layout-blocks', $blocks);

    expect(thrownBy(fn () => $this->withoutExceptionHandling()->get('/layout/any'))?->getMessage())->toBe($message);
})->with([
    'on a page' => [static fn ($block): array => [$block->text('A'), $block->newLine()], 'The page ['.ConfiguredLayoutPage::class.'] has newLine(), which breaks a line of pieces. A page stacks its blocks, one under the other: there is no line to break. For a line across, write $block->separator().'],
    'in a display' => [static fn ($block): array => [$block->display(fn (DisplayFactory $display): array => [$display->newLine()])->record(CustomerSource::class, '1')->withPage()], 'A display of the page ['.ConfiguredLayoutPage::class.'] has newLine(), which breaks a line of pieces. A display stacks its pieces: there is no line to break. For a line across, write $display->separator().'],
]);

it('draws any piece on a page, a separator as a line across', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->badge('New', Color::Success),
        $block->separator(),
        $block->code('make check')->label('Command'),
    ]);

    expect((string) $this->get('/layout/any')->assertOk()->getContent())
        ->toContain('<div class="trama-page-piece"><span class="trama-badge trama-badge-success trama-piece-badge" title="New">New</span></div>', '<hr class="trama-piece-separator">', '<dt class="trama-display-label">Command</dt>');
});
