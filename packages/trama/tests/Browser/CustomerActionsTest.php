<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\OneSessionPerBrowser;

/*
 * The actions of the demo in a real browser, against the demo API: Block and
 * Unblock in the rows of the list of customers, their modal, and a customer
 * opened over the list, in a slide-over, and saved there. The page is never
 * loaded again. The records of the API are put back after each test.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    app()->setBasePath((string) realpath(__DIR__.'/../../../../demo'));
    view()->addLocation((string) realpath(__DIR__.'/../../../../demo/resources/views'));

    Route::middleware('web')->group(AdminPanel::routes());
    app('router')->getRoutes()->refreshNameLookups();
    app(Kernel::class)->prependMiddleware(OneSessionPerBrowser::class);
});

afterEach(function (): void {
    DemoApi::reset();
});

/** Waits until a script of the page answers true. */
function untilTheCustomersShow(mixed $page, string $script, string $what): void
{
    foreach (range(1, 200) as $try) {
        if ($page->script($script) === true) {
            return;
        }

        usleep(25_000);
    }

    throw new LogicException("The page never showed {$what}. It says: ".mb_substr((string) $page->script('document.body.innerText'), 0, 300));
}

/** The list of customers, every one of them, as somebody signed in. */
function theListOfEveryCustomer(): mixed
{
    $page = visit('/admin/customers')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/admin/customers');

    untilTheCustomersShow($page, 'document.querySelector(".trama-ta-filters-clear") !== null && window.Livewire !== undefined', 'the list');

    // The list opens on the customers that are not blocked: a customer blocked here would leave it.
    $page->click('.trama-ta-filters-clear');
    untilTheCustomersShow($page, 'document.querySelector("tr[wire\\\\:key=row-9]") !== null', 'every customer');

    // From here on the page is never loaded again: a mark on it stays.
    $page->script('window.tramaNeverLoadedAgain = true');

    return $page;
}

/** The labels of the buttons at the end of the row of a customer. */
function buttonsOfTheRow(mixed $page, string $id): array
{
    return (array) $page->script('[...document.querySelectorAll("tr[wire\\\\:key=row-'.$id.'] .trama-action")].map((button) => button.innerText.trim())');
}

it('blocks a customer from its row: the modal asks for the reason and confirms, a click on the action opens no row, and the row is drawn again with Unblock', function (): void {
    $page = theListOfEveryCustomer();

    expect(buttonsOfTheRow($page, '2'))->toBe(['Block'])
        ->and(buttonsOfTheRow($page, '9'))->toBe(['Unblock']);

    // A click on the action: its modal opens, and the row, which opens the customer over the list, does not.
    $page->click('tr[wire\:key=row-2] .trama-action');
    untilTheCustomersShow($page, 'document.querySelector("dialog.trama-action-modal[open]") !== null', 'the modal of Block');

    expect($page->script('document.querySelector("dialog.trama-over")'))->toBeNull()
        ->and($page->script('document.querySelector("dialog.trama-action-modal .trama-dialog-heading").innerText'))->toBe('Block this customer?')
        ->and($page->script('document.querySelector("dialog.trama-action-modal .trama-dialog-message").innerText'))->toBe('They will not be able to sign in.')
        // The focus is inside the modal, and the page under it is out of reach.
        ->and($page->script('document.querySelector("dialog.trama-action-modal").contains(document.activeElement)'))->toBeTrue()
        ->and($page->script('document.querySelector("dialog.trama-action-modal").matches(":modal")'))->toBeTrue();

    // The reason is required: left empty, the browser stops the confirm on the field, as in the form of a page, and nothing is sent.
    $page->click('dialog.trama-action-modal .trama-action-confirm');
    usleep(300_000);

    expect($page->script('document.querySelector("#action0-reason").validity.valueMissing'))->toBeTrue()
        ->and($page->script('document.querySelector("#action0-reason").matches(":invalid")'))->toBeTrue()
        ->and($page->script('document.querySelector("dialog.trama-action-modal[open]") !== null'))->toBeTrue()
        ->and(buttonsOfTheRow($page, '2'))->toBe(['Block']);

    // With a reason, confirmed: the customer is blocked, the modal closes, and the row has Unblock where Block was.
    $page->fill('#action0-reason', 'Asked to stop');
    $page->click('dialog.trama-action-modal .trama-action-confirm');
    untilTheCustomersShow($page, 'document.querySelector(".trama-notification-success") !== null', 'the notification');

    expect($page->script('document.querySelector(".trama-notification-success .trama-notification-text").innerText'))->toBe('Customer blocked.')
        ->and($page->script('document.querySelector("dialog.trama-action-modal")'))->toBeNull()
        ->and(buttonsOfTheRow($page, '2'))->toBe(['Unblock'])
        // The focus is back on what opened the modal.
        ->and($page->script('document.activeElement.closest("tr")?.getAttribute("wire:key")'))->toBe('row-2')
        ->and($page->script('window.tramaNeverLoadedAgain'))->toBeTrue();

    // Unblock runs at the click, with no modal.
    $page->click('tr[wire\:key=row-2] .trama-action');
    untilTheCustomersShow($page, 'document.querySelectorAll(".trama-notification-success").length === 2', 'the second notification');

    expect(buttonsOfTheRow($page, '2'))->toBe(['Block'])
        ->and($page->script('document.querySelector("dialog")'))->toBeNull();

    $page->assertPathIs('/admin/customers')->assertNoJavaScriptErrors();
});

it('closes the modal of an action with Escape, sends nothing, and gives the focus back', function (): void {
    $page = theListOfEveryCustomer();

    $page->click('tr[wire\:key=row-3] .trama-action');
    untilTheCustomersShow($page, 'document.querySelector("dialog.trama-action-modal[open]") !== null', 'the modal of Block');

    $page->keys('#action0-reason', 'Escape');
    untilTheCustomersShow($page, 'document.querySelector("dialog.trama-action-modal") === null', 'the modal closed');

    expect(buttonsOfTheRow($page, '3'))->toBe(['Block'])
        ->and($page->script('document.activeElement.closest("tr")?.getAttribute("wire:key")'))->toBe('row-3')
        ->and($page->script('window.tramaNeverLoadedAgain'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('opens a customer over the list in a slide-over, saves its form there, and the list behind it shows the new name', function (): void {
    $page = theListOfEveryCustomer();

    $page->click('tr[wire\:key=row-4] td:first-child a.trama-ta-row-link');
    untilTheCustomersShow($page, 'document.querySelector("dialog.trama-over-slide[open] .trama-form-block:not(.trama-skeleton) #over-form2-name") !== null', 'the customer over the list');

    expect($page->script('document.querySelector("#trama-over-heading").innerText'))->toBe('Customer 4')
        ->and($page->script('document.querySelector(".trama-over-page-link").getAttribute("href")'))->toBe('/admin/customers/4')
        // The address is the one of the list.
        ->and($page->script('window.location.pathname'))->toBe('/admin/customers');

    $page->fill('#over-form2-name', 'Renamed Over The List');
    $page->click('dialog.trama-over .trama-form-submit');

    untilTheCustomersShow($page, 'document.querySelector("tr[wire\\\\:key=row-4]")?.innerText.includes("Renamed Over The List") === true', 'the new name in the list behind');

    expect($page->script('document.querySelector(".trama-notification-success .trama-notification-text").innerText'))->toBe('Customer saved.')
        ->and($page->script('document.querySelector("dialog.trama-over .trama-display").innerText'))->toContain('Renamed Over The List')
        ->and($page->script('window.tramaNeverLoadedAgain'))->toBeTrue();

    // Escape closes it, and the focus goes back to the row that opened it.
    $page->keys('#over-form2-name', 'Escape');
    untilTheCustomersShow($page, 'document.querySelector("dialog.trama-over") === null', 'the slide-over closed');

    expect($page->script('document.activeElement.closest("tr")?.getAttribute("wire:key")'))->toBe('row-4');

    $page->assertPathIs('/admin/customers')->assertNoJavaScriptErrors();
});
