<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\OneSessionPerBrowser;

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

    // Two people, each in a browser of their own, each with a session of their own.
    app(Kernel::class)->prependMiddleware(OneSessionPerBrowser::class);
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

    // A click on a row opens its customer over the list; the page of the customer is a link in its head.
    $page->click('.fi-ta-table tbody tr:nth-child(2) td:first-child a');
    untilThePage($page, 'document.querySelector("dialog.trama-over[open] .trama-over-page-link") !== null', 'the customer over the list');

    $page->click('dialog.trama-over .trama-over-page-link')
        ->assertPathIs('/admin/customers/2')
        ->assertSeeIn('.fi-header-heading', 'Customer 2');

    // The display and the form read the same customer, once, and load together.
    untilThePage($page, 'document.querySelector(".trama-form-block:not(.trama-skeleton) #form2-name") !== null && document.querySelector("#form2-name").value !== "" && document.querySelector(".trama-display.trama-skeleton") === null', 'the customer');

    $name = $page->script('document.querySelector("#form2-name").value');
    $email = $page->script('document.querySelector("#form2-email").value');

    expect($name)->not->toBe('')
        ->and($email)->toContain('@')
        ->and($page->script('document.querySelector(".trama-display").innerText'))->toContain($name, $email);

    // From here on the page is never loaded again: a mark on it stays.
    $page->script('window.tramaNeverLoadedAgain = true');

    // A wrong email: the API refuses it, its message stands under the field, and what was typed is kept.
    $page->fill('#form2-name', 'Renamed In The Browser')
        ->fill('#form2-email', 'not an email')
        ->click('.trama-form-submit');

    untilThePage($page, 'document.querySelector("#form2-email-error") !== null', 'the message of the API under the email');

    expect($page->script('document.querySelector("#form2-email-error").innerText'))->toBe('Enter a valid email address.')
        ->and($page->script('document.querySelector("#form2-email").getAttribute("aria-invalid")'))->toBe('true')
        ->and($page->script('document.querySelector("#form2-email").getAttribute("aria-describedby")'))->toBe('form2-email-error')
        ->and($page->script('document.querySelector("#form2-name").value'))->toBe('Renamed In The Browser')
        ->and($page->script('document.querySelector("#form2-email").value'))->toBe('not an email')
        ->and($page->script('document.querySelector("#form2-name-error")'))->toBeNull()
        // The field that was marked has the focus, nothing was saved, and nothing was notified.
        ->and($page->script('document.activeElement.id'))->toBe('form2-email')
        ->and($page->script('document.querySelector(".trama-display").innerText'))->toContain($name)
        ->and($page->script('document.querySelectorAll(".trama-notification").length'))->toBe(0);

    // A right one, sent with Enter in a field of one line: saved through the first submit.
    $page->fill('#form2-email', 'renamed.in.the.browser@example.com');
    $page->keys('#form2-email', 'Enter');

    untilThePage($page, 'document.querySelector(".trama-notification-success") !== null', 'the notification');

    expect($page->script('document.querySelector(".trama-notification-success .trama-notification-text").innerText'))->toBe('Customer saved.')
        // Heard by a screen reader: its list is a live region that was there before it.
        ->and($page->script('document.querySelector(".trama-notification-success").parentElement.getAttribute("aria-live")'))->toBe('polite')
        ->and($page->script('document.querySelector(".trama-notifications").getAttribute("role")'))->toBe('region');

    // The display reloads, by its name, and the form shows what the API answered: the email in small letters.
    untilThePage($page, 'document.querySelector(".trama-display").innerText.includes("Renamed In The Browser")', 'the new name in the display');

    expect($page->script('document.querySelector(".trama-display").innerText'))->toContain('renamed.in.the.browser@example.com')
        ->and($page->script('document.querySelector("#form2-name").value'))->toBe('Renamed In The Browser')
        ->and($page->script('document.querySelector("#form2-email-error")'))->toBeNull()
        ->and($page->script('window.tramaNeverLoadedAgain'))->toBeTrue();

    $page->assertPathIs('/admin/customers/2');

    // The notification is dismissed with its button, which has a name.
    expect($page->script('document.querySelector(".trama-notification-dismiss").getAttribute("aria-label")'))->toBe('Dismiss');

    $page->click('.trama-notification-dismiss');

    untilThePage($page, 'document.querySelector(".trama-notification") === null', 'the notification dismissed');

    // And the list has the new name: the API was written.
    $page->assertNoJavaScriptErrors();

    $page->navigate('/admin/customers?name=Renamed')->assertSeeIn('.fi-ta-table tbody', 'Renamed In The Browser');
});

it('goes back to the list with Cancel, and sends nothing', function (): void {
    $page = visit('/admin/customers')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers')
        ->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace');

    // The page of the customer, from the link in the head of the slide-over the row opens.
    $page->click('.fi-ta-table tbody tr:nth-child(2) td:first-child a');
    untilThePage($page, 'document.querySelector("dialog.trama-over[open] .trama-over-page-link") !== null', 'the customer over the list');
    $page->click('dialog.trama-over .trama-over-page-link')->assertPathIs('/admin/customers/2');

    untilThePage($page, 'document.querySelector(".trama-form-block:not(.trama-skeleton) #form2-name") !== null && document.querySelector("#form2-name").value !== ""', 'the customer');

    $page->fill('#form2-name', 'Never Saved')->click('.trama-form-cancel');

    untilThePage($page, 'window.location.pathname === "/admin/customers"', 'the list again');

    $page->assertSeeIn('.fi-ta-table tbody tr:first-child', 'Ada Lovelace')
        ->assertDontSee('Never Saved')
        ->assertNoJavaScriptErrors();
});

/** Signs in to the admin panel in a browser of its own, as the demo API knows Ana, and opens the page of a customer, its form loaded. */
function aSessionOnTheCustomer(string $id): mixed
{
    $page = visit("/admin/customers/{$id}")
        ->assertPathIs('/admin/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs("/admin/customers/{$id}");

    untilThePage($page, 'document.querySelector(".trama-form-block:not(.trama-skeleton) #form2-name") !== null && document.querySelector("#form2-name").value !== ""', 'the customer');

    return $page;
}

it('refuses with the message of the API the save of whoever opened the form before another person changed the customer, and keeps what was typed', function (): void {
    // Two people, each in a browser of their own, open the same customer.
    $first = aSessionOnTheCustomer('3');
    $second = aSessionOnTheCustomer('3');

    $first->fill('#form2-name', 'Saved By The First')->click('.trama-form-submit');
    untilThePage($first, 'document.querySelector(".trama-notification-success") !== null', 'the first save');

    // The second still has the version it opened with: the API answers with a conflict, and its message is shown.
    $second->fill('#form2-name', 'Saved By The Second')->click('.trama-form-submit');
    untilThePage($second, 'document.querySelector(".trama-notification-error") !== null', 'the refusal of the second save');

    expect($second->script('document.querySelector(".trama-notification-error .trama-notification-text").innerText'))->toBe('This customer was changed by someone else. Reload it and try again.')
        ->and($second->script('document.querySelector("#form2-name").value'))->toBe('Saved By The Second')
        ->and($second->script('document.querySelector(".trama-display").innerText'))->not->toContain('Saved By The Second');

    // The first, which saved, holds the new version: it saves again.
    $first->fill('#form2-name', 'Saved Twice By The First')->click('.trama-form-submit');
    untilThePage($first, 'document.querySelector(".trama-display").innerText.includes("Saved Twice By The First")', 'the second save of the first');

    expect($first->script('document.querySelector(".trama-notification-error")'))->toBeNull();

    $first->assertNoJavaScriptErrors();
    $second->assertNoJavaScriptErrors();
});

it('goes to the home of the panel with Cancel in a tab opened straight on the page', function (): void {
    // The address typed in the bar: the page came from no page of the panel.
    $page = aSessionOnTheCustomer('2')->navigate('/admin/customers/2')->assertPathIs('/admin/customers/2');

    untilThePage($page, 'document.querySelector(".trama-form-block:not(.trama-skeleton) #form2-name") !== null && document.querySelector("#form2-name").value !== ""', 'the customer');
    expect($page->script('document.referrer'))->toBe('');

    $page->fill('#form2-name', 'Never Saved')->click('.trama-form-cancel');

    untilThePage($page, 'window.location.pathname === "/admin"', 'the home of the panel');

    $page->assertNoJavaScriptErrors();
});
