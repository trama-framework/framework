<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * A text aligns its own lines, as CSS text-align, over what its container
 * says; a column aligns its cells and not its head. In a real browser, on
 * the stories of the gallery that show them.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);

    Route::group([], PlainPanel::routes());
});

it('centers each line of a text in a stack at the left, and its label stays at the left', function (): void {
    $page = visit('/admin/_trama/gallery/display')->resize(1280, 900);

    $placed = $page->script(<<<'JS'
        (() => {
            const label = [...document.querySelectorAll('.trama-display-label')].find((dt) => dt.textContent === 'Centered, line by line')
            const text = label.nextElementSibling
            const room = text.getBoundingClientRect()
            const range = document.createRange()
            range.selectNodeContents(text)
            const tops = [...new Set([...range.getClientRects()].map((line) => Math.round(line.top)))]
            const lines = tops.map((top) => { const same = [...range.getClientRects()].filter((line) => Math.round(line.top) === top); return [Math.min(...same.map((line) => line.left)), Math.max(...same.map((line) => line.right))] })
            const labelRange = document.createRange()
            labelRange.selectNodeContents(label)

            return { room: [room.left, room.right], lines, labelLeft: labelRange.getBoundingClientRect().left }
        })()
    JS);

    expect(count($placed['lines']))->toBeGreaterThan(1);

    foreach ($placed['lines'] as [$left, $right]) {
        expect(abs(($left - $placed['room'][0]) - ($placed['room'][1] - $right)))->toBeLessThan(2);
    }

    expect(abs($placed['labelLeft'] - $placed['room'][0]))->toBeLessThan(1);

    $page->assertNoJavaScriptErrors();
});

it('places the text of the cells of a column at the right, and its head where its label says', function (): void {
    $page = visit('/admin/_trama/gallery/table')->resize(1280, 900);

    $placed = $page->script(<<<'JS'
        (() => {
            const cell = document.querySelector('.fi-ta-cell.trama-align-right')
            const item = cell.querySelector('.fi-ta-text')
            const box = item.getBoundingClientRect()
            const end = box.right - parseFloat(getComputedStyle(item).paddingRight)
            const range = document.createRange()
            range.selectNodeContents(item)
            const text = range.getBoundingClientRect()
            const head = [...document.querySelectorAll('.fi-ta-header-cell')].find((th) => th.textContent.trim() === 'Orders placed' && th.classList.contains('trama-align-right'))

            return { gap: end - text.right, room: box.width, width: text.width, headAligned: head !== undefined }
        })()
    JS);

    expect($placed['gap'])->toBeLessThan(2)
        ->and($placed['width'])->toBeLessThan($placed['room'] / 2)
        ->and($placed['headAligned'])->toBeTrue();

    $page->assertNoJavaScriptErrors();
});
