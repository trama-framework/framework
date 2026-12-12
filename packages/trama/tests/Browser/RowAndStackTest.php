<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * A row and a stack in a real browser, on the story of the gallery that
 * shows them: where the group stands, its text aligned as the text of its
 * items inherits it, the row that stacks under a screen, the gap, and the
 * vertical alignment that stays with its container. On a phone and on a
 * wide screen.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);

    Route::group([], PlainPanel::routes());
});

/**
 * The boxes of every row and stack of the story, in the order of the page:
 * the box of the container, of each of its items (a text written straight
 * in a cell by the lines it takes), its alignments as computed and the text
 * alignment of each item.
 *
 * @return list<array<string, mixed>>
 */
function containersOf(mixed $page): array
{
    return $page->script(<<<'JS'
        [...document.querySelectorAll(".trama-container")].map((container) => {
            const box = (rect) => ({ left: rect.left, right: rect.right, top: rect.top, bottom: rect.bottom, middle: (rect.top + rect.bottom) / 2, center: (rect.left + rect.right) / 2 });
            const items = [...container.childNodes].filter((node) => node.nodeType === 1 || (node.nodeType === 3 && node.textContent.trim() !== "")).map((node) => {
                if (node.nodeType === 1) {
                    return { ...box(node.getBoundingClientRect()), textAlign: getComputedStyle(node).textAlign };
                }
                const range = document.createRange();
                range.selectNodeContents(node);
                return { ...box(range.getBoundingClientRect()), textAlign: getComputedStyle(container).textAlign };
            });
            const style = getComputedStyle(container);
            return { ...box(container.getBoundingClientRect()), items, direction: style.flexDirection, justifyContent: style.justifyContent, alignItems: style.alignItems };
        })
    JS);
}

it('places a row and a stack, their text and their gap, on a phone and on a wide screen', function (int $width): void {
    $page = visit('/admin/_trama/gallery/row-and-stack')->resize($width, 900);
    $page->page()->waitForLoadState('networkidle');

    $containers = containersOf($page);

    // The cases: a row, a stack, a row from Screen::Medium, three rows of gaps, a row holding a stack, a stack of texts and a row that wraps, a row in each of two cells.
    expect($containers)->toHaveCount(12);

    // An avatar beside a name: in the middle of each other, the pair in the center of its room.
    [$avatar, $name] = $containers[0]['items'];
    expect($containers[0]['direction'])->toBe('row')
        ->and(abs($avatar['middle'] - $name['middle']))->toBeLessThan(1.5)
        ->and($name['left'])->toBeGreaterThan($avatar['right'])
        ->and(abs(($avatar['left'] - $containers[0]['left']) - ($containers[0]['right'] - $name['right'])))->toBeLessThan(1.5);

    // A stack in the center: each item in the center, and the text of each centered, as it inherits it.
    expect($containers[1]['direction'])->toBe('column');
    foreach ($containers[1]['items'] as $item) {
        expect(abs($item['center'] - $containers[1]['center']))->toBeLessThan(1.5)
            ->and($item['textAlign'])->toBe('center');
    }

    // A row from Screen::Medium: side by side from it, one under the other under it.
    [$avatar, $name, $badge] = $containers[2]['items'];
    if ($width >= 768) {
        expect($containers[2]['direction'])->toBe('row')
            ->and($name['left'])->toBeGreaterThan($avatar['right'])
            ->and($badge['left'])->toBeGreaterThan($name['right'])
            ->and(abs($avatar['middle'] - $name['middle']))->toBeLessThan(1.5);
    } else {
        expect($containers[2]['direction'])->toBe('column')
            ->and($name['top'])->toBeGreaterThanOrEqual($avatar['bottom'])
            ->and($badge['top'])->toBeGreaterThanOrEqual($name['bottom'])
            ->and(abs($avatar['left'] - $name['left']))->toBeLessThan(1.5);
    }

    // The gap: the one of a display, 24 pixels; small, 8; extra large, 32.
    foreach ([3 => 24, 4 => 8, 5 => 32] as $position => $gap) {
        [$first, $second] = $containers[$position]['items'];
        expect(round($second['left'] - $first['right']))->toEqual($gap);
    }

    // A row of an avatar and a stack, in the middle of each other; the stack inside keeps its own alignment, at the top.
    [$avatar, $stack] = $containers[6]['items'];
    expect(abs($avatar['middle'] - $stack['middle']))->toBeLessThan(1.5)
        ->and($containers[6]['alignItems'])->toBe('center')
        ->and($containers[7]['justifyContent'])->not->toBe('center')
        ->and($containers[7]['items'][1]['top'])->toBeGreaterThanOrEqual($containers[7]['items'][0]['bottom']);

    // In a cell: an avatar beside a name, in the middle of each other, small apart.
    foreach ([10, 11] as $position) {
        [$avatar, $name] = $containers[$position]['items'];
        expect(abs($avatar['middle'] - $name['middle']))->toBeLessThan(1.5)
            ->and(round($name['left'] - $avatar['right']))->toEqual(8);
    }

    $page->assertNoJavaScriptErrors();
})->with(['a phone' => [390], 'a wide screen' => [1280]]);

it('gives the texts of a stack its colour and its size, as CSS inherits them, and a text that says its colour keeps it', function (): void {
    $page = visit('/admin/_trama/gallery/row-and-stack')->resize(1280, 900);

    $drawn = $page->script(<<<'JS'
        (() => {
            const text = (label) => [...document.querySelectorAll('.trama-display-label')].find((dt) => dt.textContent === label).nextElementSibling
            const stack = text('Inherits').closest('.trama-container')
            const style = (element) => { const computed = getComputedStyle(element); return [computed.color, computed.fontSize, computed.fontWeight] }

            return { stack: style(stack), inherits: style(text('Inherits')), own: style(text('Says its own')) }
        })()
    JS);

    expect($drawn['inherits'])->toBe($drawn['stack'])
        ->and($drawn['own'][0])->not->toBe($drawn['stack'][0])
        ->and($drawn['own'][1])->toBe($drawn['stack'][1]);

    $page->assertNoJavaScriptErrors();
});
