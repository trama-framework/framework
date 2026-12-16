<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * What Enter does in a form, in a real browser, on the form of the gallery:
 * a form of HTML, drawn with the code of a panel.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);

    Route::group([], PlainPanel::routes());
});

it('writes a new line with Enter in a text area, and submits nothing', function (): void {
    $page = visit('/admin/_trama/gallery/form');

    $page->page()->waitForSelector('#case0-notes');
    $page->script('window.tramaSubmits = 0; document.querySelector("#case0-notes").form.addEventListener("submit", () => window.tramaSubmits++)');

    $page->fill('#case0-notes', 'One line');
    $page->keys('#case0-notes', 'Enter');

    expect($page->script('document.querySelector("#case0-notes").value'))->toBe("One line\n")
        ->and($page->script('window.tramaSubmits'))->toBe(0);

    // In a field of one line of the same form, Enter submits through the first submit.
    $page->script('document.querySelector("#case0-notes").form.addEventListener("submit", (event) => { window.tramaSubmitter = event.submitter?.textContent.trim() })');
    $page->fill('#case0-name', 'Lisbon');
    $page->keys('#case0-name', 'Enter');

    expect($page->script('window.tramaSubmits'))->toBe(1)
        ->and($page->script('window.tramaSubmitter'))->toBe('Create');

    $page->assertNoJavaScriptErrors();
});
