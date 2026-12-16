<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * The first form of the demo in a real browser, against the demo API: the
 * list of customers, a click on a row, the page of that customer, and its
 * form. The records of the API are put back after each test.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(AdminPanel::routes());
});

afterEach(function (): void {
    DemoApi::reset();
});

/** Waits until a script of the page answers true: what a block draws arrives some time after the click. */
function untilThePage(mixed $page, string $script, string $what): void
{
    foreach (range(1, 200) as $try) {
        if ($page->script($script) === true) {
            return;
        }

        usleep(25_000);
    }

    throw new LogicException("The page never showed {$what}.");
}

it('opens a customer from the list, keeps what was typed when the API refuses it, saves, notifies, and shows the new name without loading the page again', function (): void {
    $page = visit('/admin/customers')
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    // A row is a link to the page of its customer.
    $page->click('.fi-ta-table tbody tr:nth-child(2) td:first-child a')
        ->assertPathIs('/admin/customers/2')
        ->assertSeeIn('.fi-header-heading', 'Customer 2');

    // The display and the form read the same customer, once, and load together.
    untilThePage($page, 'document.querySelector("#form1-name")?.value !== "" && document.querySelector(".trama-form-block.trama-skeleton") === null && document.querySelector(".trama-display.trama-skeleton") === null', 'the customer');

    $name = $page->script('document.querySelector("#form1-name").value');
    $email = $page->script('document.querySelector("#form1-email").value');

    expect($name)->not->toBe('')
        ->and($email)->toContain('@')
        ->and($page->script('document.querySelector(".trama-display").innerText'))->toContain($name, $email);

    // From here on the page is never loaded again: a mark on it stays.
    $page->script('window.tramaNeverLoadedAgain = true');

    // A wrong email: the API refuses it, its message stands under the field, and what was typed is kept.
    $page->fill('#form1-name', 'Renamed In The Browser')
        ->fill('#form1-email', 'not an email')
        ->click('.trama-form-submit');

    untilThePage($page, 'document.querySelector("#form1-email-error") !== null', 'the message of the API under the email');

    expect($page->script('document.querySelector("#form1-email-error").innerText'))->toBe('Enter a valid email address.')
        ->and($page->script('document.querySelector("#form1-email").getAttribute("aria-invalid")'))->toBe('true')
        ->and($page->script('document.querySelector("#form1-email").getAttribute("aria-describedby")'))->toBe('form1-email-error')
        ->and($page->script('document.querySelector("#form1-name").value'))->toBe('Renamed In The Browser')
        ->and($page->script('document.querySelector("#form1-email").value'))->toBe('not an email')
        ->and($page->script('document.querySelector("#form1-name-error")'))->toBeNull()
        // The field that was marked has the focus, nothing was saved, and nothing was notified.
        ->and($page->script('document.activeElement.id'))->toBe('form1-email')
        ->and($page->script('document.querySelector(".trama-display").innerText'))->toContain($name)
        ->and($page->script('document.querySelectorAll(".trama-notification").length'))->toBe(0);

    // A right one, sent with Enter in a field of one line: saved through the first submit.
    $page->fill('#form1-email', 'renamed.in.the.browser@example.com');
    $page->keys('#form1-email', 'Enter');

    untilThePage($page, 'document.querySelector(".trama-notification-success") !== null', 'the notification');

    expect($page->script('document.querySelector(".trama-notification-success .trama-notification-text").innerText'))->toBe('Customer saved.')
        // Heard by a screen reader: its list is a live region that was there before it.
        ->and($page->script('document.querySelector(".trama-notification-success").parentElement.getAttribute("aria-live")'))->toBe('polite')
        ->and($page->script('document.querySelector(".trama-notifications").getAttribute("role")'))->toBe('region');

    // The display reloads, by its name, and the form shows what the API answered: the email in small letters.
    untilThePage($page, 'document.querySelector(".trama-display").innerText.includes("Renamed In The Browser")', 'the new name in the display');

    expect($page->script('document.querySelector(".trama-display").innerText'))->toContain('renamed.in.the.browser@example.com')
        ->and($page->script('document.querySelector("#form1-name").value'))->toBe('Renamed In The Browser')
        ->and($page->script('document.querySelector("#form1-email-error")'))->toBeNull()
        ->and($page->script('window.tramaNeverLoadedAgain'))->toBeTrue();

    $page->assertPathIs('/admin/customers/2');

    // The notification is dismissed with its button, which has a name.
    expect($page->script('document.querySelector(".trama-notification-dismiss").getAttribute("aria-label")'))->toBe('Dismiss');

    $page->click('.trama-notification-dismiss');

    untilThePage($page, 'document.querySelector(".trama-notification") === null', 'the notification dismissed');

    // And the list has the new name: the API was written.
    $page->assertNoJavaScriptErrors();

    visit('/admin/customers?name=Renamed')->assertSeeIn('.fi-ta-table tbody', 'Renamed In The Browser');
});

it('goes back to the list with Cancel, and sends nothing', function (): void {
    $page = visit('/admin/customers')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    $page->click('.fi-ta-table tbody tr:nth-child(2) td:first-child a')->assertPathIs('/admin/customers/2');

    untilThePage($page, 'document.querySelector("#form1-name")?.value !== "" && document.querySelector(".trama-form-block.trama-skeleton") === null', 'the customer');

    $page->fill('#form1-name', 'Never Saved')->click('.trama-form-cancel');

    untilThePage($page, 'window.location.pathname === "/admin/customers"', 'the list again');

    $page->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace')
        ->assertDontSee('Never Saved')
        ->assertNoJavaScriptErrors();
});
