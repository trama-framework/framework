<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request as ApiRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\PlainPanel;
use Trama\Tests\Fixtures\RowClick\LoomPanel;

/*
 * Tabs, the field of Markdown and a text that leads somewhere, in a real
 * browser: the keys of the tabs, a block in a closed tab that asks the API
 * only when its tab is opened, a preview drawn by the server that runs
 * nothing written in it, and a link of a text in a row that opens a page.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
    Route::middleware('web')->group(LoomPanel::routes());
    Route::group([], PlainPanel::routes());
});

/** Signs in on the way to the page of the layout panel whose blocks the configuration writes. */
function openTheTabs(): mixed
{
    return visit('/layout/any')
        ->resize(1280, 900)
        ->assertPathIs('/layout/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs('/layout/any');
}

/** Waits until the page says this is true. */
function untilTheTabs(mixed $page, string $condition, string $what): void
{
    foreach (range(1, 120) as $try) {
        if ($page->script($condition) === true) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The page never got to this: {$what}. It shows: ".substr((string) $page->script('document.querySelector(".fi-page-content")?.innerText ?? ""'), 0, 600));
}

/** What the focus is on: the text of the tab, or the tag of anything else. */
function focusedTab(mixed $page): string
{
    return (string) $page->script('document.activeElement?.getAttribute("role") === "tab" ? document.activeElement.innerText.trim() : (document.activeElement?.tagName ?? "")');
}

it('opens a tab with the keys of the pattern of tabs: the arrows move the focus, round, Home and End, Enter opens', function (): void {
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->tabs([
            $block->tab('One', [$block->text('The first panel')]),
            $block->tab('Two', [$block->text('The second panel')]),
            $block->tab('Three', [$block->text('The third panel')]),
        ]),
    ]);

    $page = openTheTabs();
    untilTheTabs($page, 'document.querySelector(".trama-tabs")?._x_dataStack !== undefined', 'the tabs took their script');

    $page->assertSee('The first panel')->assertDontSee('The second panel');

    // One stop of the key Tab: the chosen tab.
    $page->script('document.querySelector("[role=tab][aria-selected=true]").focus()');
    expect(focusedTab($page))->toBe('One');

    $page->keys(':focus', 'ArrowRight');
    expect(focusedTab($page))->toBe('Two');
    // The focus alone opens nothing: opening a tab may load its blocks.
    $page->assertSee('The first panel');

    $page->keys(':focus', 'Enter');
    untilTheTabs($page, 'document.querySelector("[role=tab][aria-selected=true]").innerText.trim() === "Two"', 'Enter opened the second tab');
    $page->assertSee('The second panel')->assertDontSee('The first panel');

    $page->keys(':focus', 'ArrowRight');
    $page->keys(':focus', 'ArrowRight');
    expect(focusedTab($page))->toBe('One');

    $page->keys(':focus', 'ArrowLeft');
    expect(focusedTab($page))->toBe('Three');

    $page->keys(':focus', 'Home');
    expect(focusedTab($page))->toBe('One');

    $page->keys(':focus', 'End');
    expect(focusedTab($page))->toBe('Three');

    $page->keys(':focus', ' ');
    untilTheTabs($page, 'document.querySelector("[role=tab][aria-selected=true]").innerText.trim() === "Three"', 'Space opened the third tab');

    expect($page->script('[...document.querySelectorAll("[role=tab]")].map((tab) => [tab.getAttribute("aria-selected"), tab.tabIndex, document.getElementById(tab.getAttribute("aria-controls")).hidden])'))
        ->toBe([['false', -1, true], ['false', -1, true], ['true', 0, false]]);

    $page->assertNoJavaScriptErrors();
});

it('asks the API for a block in a closed tab only when its tab is opened, once', function (): void {
    $asked = [];
    Http::fake(function (ApiRequest $request) use (&$asked) {
        $asked[] = (string) parse_url($request->url(), PHP_URL_PATH);

        // Nothing is faked: the call goes on to the demo API.
        return null;
    });

    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->tabs([
            $block->tab('Note', [$block->text('Nothing to load here')]),
            $block->tab('Customers', [$block->table(CustomerTable::class)]),
            $block->tab('Card', [
                $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record(CustomerSource::class, '1'),
            ]),
        ]),
    ]);

    $page = openTheTabs();
    untilTheTabs($page, 'window.Livewire !== undefined && document.querySelectorAll(".trama-skeleton").length === 2', 'the two blocks are skeletons');
    usleep(500_000);

    $before = $asked;

    // The page is open and the blocks are in it: nothing was asked for them.
    expect(array_values(array_filter($before, static fn (string $path): bool => str_starts_with($path, '/customers'))))->toBe([]);

    $page->click('[role=tab]:nth-child(2)');
    untilTheTabs($page, 'document.querySelectorAll(".trama-skeleton").length === 1 && document.querySelector(".fi-ta-table")?.innerText.includes("Ada Lovelace") === true', 'the table of the second tab loaded');
    usleep(300_000);

    $afterTheTable = array_values(array_filter(array_slice($asked, count($before)), static fn (string $path): bool => str_starts_with($path, '/customers')));

    // The table asked once; the display of the closed third tab, nothing.
    expect($afterTheTable)->toBe(['/customers']);

    $page->click('[role=tab]:nth-child(3)');
    untilTheTabs($page, 'document.querySelector(".trama-display:not(.trama-skeleton)")?.innerText.includes("Ada Lovelace") === true', 'the display of the third tab loaded');

    expect(array_values(array_filter(array_slice($asked, count($before)), static fn (string $path): bool => str_starts_with($path, '/customers'))))->toBe(['/customers', '/customers/1']);

    // Back to a tab already opened: it is there, and nothing is asked again.
    $page->click('[role=tab]:nth-child(2)');
    usleep(300_000);

    expect(array_values(array_filter(array_slice($asked, count($before)), static fn (string $path): bool => str_starts_with($path, '/customers'))))->toBe(['/customers', '/customers/1']);

    $page->assertNoJavaScriptErrors();
});

it('previews the text of a field of Markdown, drawn by the server, running nothing written in it, and opens on Write after an error', function (): void {
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->form(fn (FieldFactory $field): array => [
            $field->markdown('notes')->required(),
        ])->actions(fn (ActionFactory $action): array => [
            $action->submit('Comment', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
        ]),
    ]);

    $page = openTheTabs();
    untilTheTabs($page, 'window.Livewire !== undefined && document.querySelector(".trama-tabs")?._x_dataStack !== undefined', 'the field took its script');

    $page->script('window.tramaRan = 0');
    $page->type('.trama-textarea textarea', "## Steps\n\n- [x] spun\n\n<img src=x onerror=\"window.tramaRan++\"> <script>window.tramaRan++</script> [click](javascript:window.tramaRan++)");
    $page->click('[role=tab]:nth-child(2)');

    untilTheTabs($page, 'document.querySelector(".trama-markdown-preview .trama-markdown h2")?.innerText === "Steps"', 'the preview arrived');

    expect($page->script('document.querySelector(".trama-markdown-preview .trama-markdown").innerHTML'))
        ->toContain('&lt;img src=x onerror="window.tramaRan++"&gt;', '&lt;script&gt;window.tramaRan++&lt;/script&gt;', '<a>click</a>')
        ->and($page->script('document.querySelectorAll(".trama-markdown-preview img, .trama-markdown-preview script").length'))->toBe(0);

    $page->click('.trama-markdown-preview a');
    usleep(200_000);

    expect($page->script('window.tramaRan'))->toBe(0);

    // Emptied and sent from Preview: the form marks it, and the field is back on Write, with its message in sight.
    $page->script('(() => { const area = document.querySelector("textarea"); area.value = ""; area.dispatchEvent(new Event("input", { bubbles: true })) })()');
    $page->click('.trama-form-submit');

    untilTheTabs($page, 'document.querySelector("[data-validation-error]") !== null', 'the form marked the field');

    expect($page->script('[document.querySelector("[role=tab][aria-selected=true]").innerText.trim(), document.querySelector("textarea").offsetParent !== null, document.querySelector("[data-validation-error]").offsetParent !== null]'))
        ->toBe(['Write', true, true]);

    $page->assertNoJavaScriptErrors();
});

it('lets the link of a text in a row that opens a page win: reached by the keyboard, and a click on it does not open the row', function (): void {
    $page = visit('/looms/linked')->resize(1280, 900);

    untilTheTabs($page, 'document.querySelector("td a.trama-link") !== null', 'the table drew its links');

    // From the link of the row, the next stop of the key Tab is the link of the text in it.
    $page->script('document.querySelector("tbody tr:first-child a.trama-ta-row-link:not([aria-hidden])").focus()');
    $page->keys(':focus', 'Tab');

    expect($page->script('document.activeElement.matches("tbody tr:first-child a.trama-link") && document.activeElement.innerText.trim()'))->toBe('north');

    $page->click('tbody tr:first-child a.trama-link');
    $page->assertPathIs('/looms/about')->assertSee('Every loom of Acme.');

    // A click on the row, anywhere else, opens the page of its loom.
    $page = visit('/looms/linked')->resize(1280, 900);
    untilTheTabs($page, 'document.querySelector("td a.trama-link") !== null', 'the table drew its links');
    $page->click('tbody tr:first-child td:first-child a.trama-ta-row-link');
    $page->assertPathIs('/looms/north/jacquard');

    $page->assertNoJavaScriptErrors();
});

it('draws the case of the gallery opened on Preview with its preview at once, asking nothing', function (string $scheme): void {
    $page = visit('/admin/_trama/gallery/markdown-field', ['colorScheme' => $scheme])->resize(1280, 900);

    // Read before anything could be asked: the preview came with the page.
    expect($page->script('[...document.querySelectorAll(".trama-markdown-preview h2")].map((heading) => heading.innerText.trim())'))->toBe(['Steps'])
        ->and($page->script('document.querySelector(".trama-markdown-preview h2").offsetParent !== null'))->toBeTrue();

    $page->page()->waitForLoadState('networkidle');

    expect($page->script('performance.getEntriesByType("resource").filter((entry) => entry.name.includes("/update")).length'))->toBe(0)
        ->and($page->script('[...document.querySelectorAll(".trama-markdown-preview h2")].map((heading) => heading.innerText.trim())'))->toBe(['Steps']);

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);
