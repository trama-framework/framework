<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Layout\LayoutPanel;

/*
 * What a grid with a horizontal alignment draws: the same elements in the
 * same order as one with none, a class on the grid alone, one for each
 * screen written. Where its items stand is measured in the browser tests.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The content of the layout page with these blocks, from its first grid to the end of the content of the page. */
function fromTheFirstGrid(Closure $blocks): string
{
    config()->set('layout-blocks', $blocks);

    $html = withoutMarks((string) test()->get('/layout/any')->assertOk()->getContent());
    $from = strpos($html, '<div class="trama-grid-box">');

    $to = strpos($html, '</main>', (int) $from);

    expect($from)->not->toBeFalse()->and($to)->not->toBeFalse();

    return substr($html, (int) $from, (int) $to - (int) $from);
}

it('draws an aligned grid with the elements of one with no alignment, in the same order: a class of the grid is all that differs', function (HorizontalAlignment $alignment, string $class): void {
    $grid = static fn ($block) => $block->grid([$block->image(null, 'Acme'), $block->text('Acme Loom'), $block->text(null)])->columns(2);

    $plain = fromTheFirstGrid(static fn ($block): array => [$grid($block)]);
    $aligned = fromTheFirstGrid(static fn ($block): array => [$grid($block)->horizontalAlignment($alignment)]);

    expect($aligned)->not->toBe($plain)
        ->and(str_replace('trama-grid trama-grid-base '.$class, 'trama-grid trama-grid-base', $aligned))->toBe($plain);
})->with([
    'at the left' => [HorizontalAlignment::Left, 'trama-align-left'],
    'in the center' => [HorizontalAlignment::Center, 'trama-align-center'],
    'at the right' => [HorizontalAlignment::Right, 'trama-align-right'],
]);

it('writes the alignment of a grid on the grid alone: not on its items, nor on a grid or a stack inside it', function (): void {
    $html = fromTheFirstGrid(static fn ($block): array => [
        $block->grid([
            $block->grid([$block->text('Acme')])->columns(2),
            $block->stack([$block->text('Loom')]),
        ])->columns(2)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
    ]);

    preg_match_all('#class="([^"]*trama-[^"]*align-[^"]*)"#', $html, $aligned);

    expect($aligned[1])->toBe(['trama-grid trama-grid-base trama-medium-align-center']);
});

it('writes a class for each screen a grid says an alignment from, beside its vertical alignment', function (): void {
    $html = fromTheFirstGrid(static fn ($block): array => [
        $block->grid([$block->text('Acme')])->columns(2)
            ->horizontalAlignment(HorizontalAlignment::Right)
            ->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Small)
            ->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large)
            ->verticalAlignment(VerticalAlignment::Stretch),
    ]);

    expect(classesOf($html, 'trama-grid')[0])->toBe('trama-grid trama-grid-base trama-align-right trama-small-align-center trama-large-align-left trama-vertical-align-stretch');
});

it('keeps the last alignment a grid writes for the same screen', function (): void {
    $html = fromTheFirstGrid(static fn ($block): array => [
        $block->grid([$block->text('Acme')])->columns(2)->horizontalAlignment(HorizontalAlignment::Center)->horizontalAlignment(HorizontalAlignment::Left),
    ]);

    expect(classesOf($html, 'trama-grid')[0])->toBe('trama-grid trama-grid-base trama-align-left');
});
