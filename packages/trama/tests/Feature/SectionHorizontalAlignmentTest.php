<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;

/*
 * What a section with a horizontal alignment draws, and an item that says
 * its own: the same elements in the same order as with none, a class on the
 * body of the section alone, one for each screen written. Where the items
 * stand is measured in the browser tests.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** The content of the layout page with these blocks, from its first section to the end of the content of the page. */
function fromTheFirstSection(Closure $blocks): string
{
    config()->set('layout-blocks', $blocks);

    // What Livewire writes on a block is written again at each drawing: its id and its state.
    $html = (string) preg_replace('#\swire:[\w.-]+="[^"]*"#', '', withoutMarks((string) test()->get('/layout/any')->assertOk()->getContent()));
    $from = strpos($html, '<section');
    $to = strpos($html, '</main>', (int) $from);

    expect($from)->not->toBeFalse()->and($to)->not->toBeFalse();

    return substr($html, (int) $from, (int) $to - (int) $from);
}

it('draws an aligned section with the elements of one with no alignment, in the same order: a class of its body is all that differs', function (HorizontalAlignment $alignment, string $class, bool $flush): void {
    $section = static function ($block) use ($flush) {
        $section = $block->section([$block->image(null, 'Acme'), $block->text('Acme Loom'), $block->table(CustomerTable::class)])->title('Acme')->withPage();

        return $flush ? $section->flush() : $section;
    };

    $plain = fromTheFirstSection(static fn ($block): array => [$section($block)]);
    $aligned = fromTheFirstSection(static fn ($block): array => [$section($block)->horizontalAlignment($alignment)]);

    expect($aligned)->not->toBe($plain)
        ->and(str_replace('fi-section-content trama-section-content trama-grid '.$class, 'fi-section-content trama-section-content trama-grid', $aligned))->toBe($plain);
})->with([
    'at the left' => [HorizontalAlignment::Left, 'trama-align-left', false],
    'in the center' => [HorizontalAlignment::Center, 'trama-align-center', false],
    'at the right' => [HorizontalAlignment::Right, 'trama-align-right', false],
    'flush, in the center' => [HorizontalAlignment::Center, 'trama-align-center', true],
    'flush, at the right' => [HorizontalAlignment::Right, 'trama-align-right', true],
]);

it('writes a class on the body of a section for each screen it says an alignment from, in a display too', function (): void {
    $html = fromTheFirstSection(static fn ($block): array => [
        $block->section([$block->text('Acme')])
            ->horizontalAlignment(HorizontalAlignment::Right)
            ->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Small)
            ->horizontalAlignment(HorizontalAlignment::Left, from: Screen::Large),
        $block->display(fn (DisplayFactory $display): array => [
            $display->section([$display->text('Loom')])->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    expect(classesOf($html, 'trama-section-content'))->toBe([
        'fi-section-content trama-section-content trama-grid trama-align-right trama-small-align-center trama-large-align-left',
        'fi-section-content trama-section-content trama-grid trama-medium-align-center',
    ]);
});

it('adds nothing around an item that says its own alignment: its classes are on the piece, in a grid of a page, a stack, a row and a section', function (): void {
    $items = static fn ($place, ?HorizontalAlignment $own): array => [
        // A grid is of a page only.
        ...($place instanceof BlockFactory ? [$place->grid([$own === null ? $place->text('In a grid') : $place->text('In a grid')->horizontalAlignment($own, from: Screen::Medium)])->horizontalAlignment(HorizontalAlignment::Center)] : []),
        $place->stack([$own === null ? $place->text('In a stack') : $place->text('In a stack')->horizontalAlignment($own)])->horizontalAlignment(HorizontalAlignment::Center),
        $place->row([$own === null ? $place->text('In a row') : $place->text('In a row')->horizontalAlignment($own)])->horizontalAlignment(HorizontalAlignment::Center),
        $place->section([$own === null ? $place->text('In a section') : $place->text('In a section')->horizontalAlignment($own)])->horizontalAlignment(HorizontalAlignment::Center),
    ];
    $drawn = static fn (?HorizontalAlignment $own): string => fromTheFirstSection(static fn ($block): array => [
        $block->section($items($block, $own)),
        $block->display(fn (DisplayFactory $display): array => $items($display, $own))->record(CustomerSource::class, '1')->withPage(),
    ]);

    $plain = $drawn(null);
    $said = $drawn(HorizontalAlignment::Left);

    // The piece becomes a box of its own with its alignment; every other element is as it was.
    $without = (string) preg_replace(['#<span class="trama-text-aligned trama-(?:medium-)?align-left">([^<]*)</span>#', '# class="trama-text-aligned trama-(?:medium-)?align-left"#'], ['$1', ''], $said);

    expect(substr_count($said, 'trama-text-aligned'))->toBe(7)
        ->and($without)->toBe((string) preg_replace('# class=""#', '', $plain));
});
