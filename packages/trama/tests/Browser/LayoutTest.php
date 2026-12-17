<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\VerticalAlignment;
use Trama\Tests\Fixtures\Configured\SizedTable;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * Columns, sections, blocks that load apart and blocks that fail, in a real
 * browser, against the demo API, on fixture pages.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'file');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
    Route::group([], PlainPanel::routes());
});

/** Signs in on the way to a page of the layout panel. */
function openTheLayout(string $address, int $width = 1280): mixed
{
    return visit($address)
        ->resize($width, 900)
        ->assertPathIs('/layout/login')
        ->fill('email', 'ana@example.com')
        ->fill('password', 'trama-demo')
        ->click('button[type=submit]')
        ->assertPathIs($address);
}

/** How many requests Livewire sent from here on, counted as each one leaves. */
function livewireRequests(mixed $page): int
{
    return (int) $page->script('(() => { if (window.__tramaUpdates === undefined) { window.__tramaUpdates = 0; window.Livewire.hook("request", () => { window.__tramaUpdates++ }) } return window.__tramaUpdates })()');
}

/** Waits until the page says this is true. */
function until(mixed $page, string $condition, string $what): void
{
    foreach (range(1, 120) as $try) {
        if ($page->script($condition) === true) {
            return;
        }

        usleep(50_000);
    }

    throw new LogicException("The page never got to this: {$what}. It shows: ".substr((string) $page->script('document.querySelector(".fi-page-content")?.innerText ?? ""'), 0, 600));
}

/**
 * Where each block of the page is, in the page, in the order they are written.
 *
 * @return list<array{left: int, top: int, width: int, height: int}>
 */
function blocksPlaced(mixed $page): array
{
    return (array) $page->script(<<<'JS'
        [...document.querySelectorAll('[wire\\:snapshot]')].filter((block) => block.matches('.fi-page-content *')).map((block) => {
            const box = block.getBoundingClientRect()

            return { left: Math.round(box.left), top: Math.round(box.top + window.scrollY), width: Math.round(box.width), height: Math.round(box.height) }
        })
    JS);
}

it('places the items of a grid side by side by their spans on a wide screen, and stacks them in the written order on a narrow one', function (): void {
    $page = openTheLayout('/layout/wrapped');

    until($page, 'document.querySelectorAll(".fi-ta-row").length > 0', 'the tables drew their rows');

    [$customers, $display, $events] = blocksPlaced($page);
    $columns = $page->script('[...document.querySelectorAll(".trama-grid-box > .trama-grid > .trama-grid-item")].map((column) => column.getBoundingClientRect().width)');

    // Two columns, the first twice as wide as the second, apart by the gap; the last table under both, as wide as the page.
    expect($customers['top'])->toBe($display['top'])
        ->and($display['left'])->toBeGreaterThan($customers['left'] + $customers['width'])
        ->and($columns)->toHaveCount(2)
        // Two columns of three and one: the first twice as wide as the second, and the gap between them.
        ->and(abs($columns[0] - 2 * $columns[1]))->toBeLessThan(26)
        ->and($events['top'])->toBeGreaterThan($customers['top'] + $customers['height'])
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->resize(390, 844);
    usleep(300_000);

    [$customers, $display, $events] = blocksPlaced($page);

    expect($customers['left'])->toBe($display['left'])
        ->and($display['top'])->toBeGreaterThan($customers['top'] + $customers['height'] - 1)
        ->and($events['top'])->toBeGreaterThan($display['top'] + $display['height'] - 1)
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('loads a block only when it enters the visible area, one request each, and nothing moves when its records arrive', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->table(CustomerTable::class)->withPage(),
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->text($customer?->name)->size(Size::Large)->label('Name'),
            $display->text($customer?->email)->label('Email'),
        ])->record(CustomerSource::class, '1'),
        $block->table(EventTable::class),
    ]);

    $page = openTheLayout('/layout/any');

    until($page, 'window.Livewire !== undefined && document.querySelectorAll(".trama-skeleton").length === 2', 'the two skeletons are drawn');
    livewireRequests($page);
    usleep(500_000);

    // Below the first table: nothing was asked for them yet.
    expect(livewireRequests($page))->toBe(0);

    $before = blocksPlaced($page);
    $labelsBefore = $page->script('[...document.querySelectorAll(".trama-display-label, .fi-ta-header-cell")].map((label) => Math.round(label.getBoundingClientRect().top + window.scrollY))');

    $page->script('window.scrollTo(0, document.documentElement.scrollHeight)');

    until($page, 'document.querySelectorAll(".trama-skeleton").length === 0 && document.querySelector(".trama-display").innerText.includes("Ada Lovelace")', 'the two blocks loaded');

    expect(livewireRequests($page))->toBe(2)
        ->and($page->script('[...document.querySelectorAll(".trama-display-label, .fi-ta-header-cell")].map((label) => Math.round(label.getBoundingClientRect().top + window.scrollY))'))->toBe($labelsBefore);

    $after = blocksPlaced($page);

    // The display and the table keep their place and their height: what is under them does not move.
    foreach ([1, 2] as $block) {
        expect($after[$block]['top'])->toBe($before[$block]['top'])
            ->and(abs($after[$block]['height'] - $before[$block]['height']))->toBeLessThanOrEqual(1);
    }

    $page->assertNoJavaScriptErrors();
});

it('draws the other blocks when one fails, and draws that one when the person tries again and the API answers', function (): void {
    $answered = 0;

    Http::fake(['*/events*' => function () use (&$answered) {
        return $answered++ === 0
            ? Http::response(['title' => 'Database exploded'], 500)
            : Http::response(['items' => [['id' => 'e1', 'description' => 'Came back', 'customer' => ['id' => '1', 'label' => 'Ada Lovelace']]], '_meta' => ['pagination' => ['next_cursor' => null, 'previous_cursor' => null, 'page_size' => 10]]]);
    }]);

    $page = openTheLayout('/layout/three');

    $page->assertSeeIn('.trama-block-failed', 'Something went wrong.')
        ->assertSeeIn('.trama-block-failed', 'If you need help, quote the code')
        ->assertDontSee('Database exploded')
        ->assertSee('Ada Lovelace')
        ->assertSee('Alan Turing');

    // The button does something once Livewire took the three blocks in hand.
    until($page, 'window.Livewire !== undefined && window.Livewire.all().filter((component) => component.name !== "trama-page-over-host").length === 3', 'Livewire took the blocks in hand');

    $page->click('.trama-block-failed-retry');

    until($page, 'document.querySelector(".trama-block-failed") === null && document.body.innerText.includes("Came back")', 'the block drew once the API answered');

    $page->assertSee('Ada Lovelace')
        ->assertSee('Alan Turing')
        ->assertNoJavaScriptErrors();
});

it('paints the sidebar down to the foot of a story longer than the screen', function (string $scheme): void {
    $page = visit('/admin/_trama/gallery/table', ['colorScheme' => $scheme])->resize(1280, 900);

    $painted = $page->script(<<<'JS'
        (() => {
            const layout = document.querySelector('.fi-layout')
            const sidebar = document.querySelector('.fi-main-sidebar')

            return {
                longer: document.documentElement.scrollHeight > window.innerHeight + 200,
                toTheFoot: Math.round(layout.getBoundingClientRect().bottom + window.scrollY) >= document.documentElement.scrollHeight - 1,
                band: getComputedStyle(layout).backgroundImage.startsWith('linear-gradient'),
                sameSurface: getComputedStyle(layout).getPropertyValue('--trama-sidebar-surface').trim() !== '' && getComputedStyle(sidebar).backgroundColor !== 'rgba(0, 0, 0, 0)',
                width: Math.round(sidebar.getBoundingClientRect().width),
            }
        })()
    JS);

    expect($painted)->toBe(['longer' => true, 'toTheFoot' => true, 'band' => true, 'sameSurface' => true, 'width' => 320]);
})->with(['light', 'dark']);

it('draws the initials where a picture does not load, and keeps a picture that does', function (): void {
    $page = visit('/admin/_trama/gallery/avatar')->resize(1280, 900);

    $page->assertSee('A picture that does not load');

    foreach (range(1, 120) as $try) {
        if ($page->script('document.querySelectorAll(\'img[src="/_trama/no-such-avatar.png"]\').length === 0') === true) {
            break;
        }

        usleep(50_000);
    }

    expect($page->script(<<<'JS'
        (() => {
            const broken = [...document.querySelectorAll('.trama-avatar')].filter((avatar) => avatar.closest('.trama-container')?.innerText.includes('Grace Hopper'))
            const loaded = [...document.querySelectorAll('.trama-avatar img')].filter((picture) => picture.getAttribute('src').startsWith('data:'))

            return {
                // The address answers 404: the picture is gone, and the initials are what is seen.
                pictureGone: document.querySelectorAll('img[src="/_trama/no-such-avatar.png"]').length === 0,
                initials: broken.map((avatar) => avatar.innerText.trim()),
                initialsSeen: broken.every((avatar) => avatar.querySelector('.trama-avatar-initials').getBoundingClientRect().width > 0),
                // A picture that loads stays, over its initials.
                picturesKept: loaded.length > 0 && loaded.every((picture) => picture.complete && picture.naturalWidth > 0),
                hidden: [...document.querySelectorAll('.trama-avatar')].every((avatar) => avatar.getAttribute('aria-hidden') === 'true'),
            }
        })()
    JS))->toBe(['pictureGone' => true, 'initials' => ['GH'], 'initialsSeen' => true, 'picturesKept' => true, 'hidden' => true]);

    $page->assertNoJavaScriptErrors();
});

/**
 * Records, from now on, each time a block of the page is marked busy: which
 * block, what it says to a screen reader, whether its content is out of
 * reach, its bar, and whether another block was busy with it. A click waits
 * for the page to settle, so what was seen meanwhile is read afterwards.
 */
function watchBusy(mixed $page): void
{
    $page->script(<<<'JS'
        (() => {
            window.__tramaBusy = []
            new MutationObserver((changes) => changes.forEach((change) => {
                const block = change.target

                if (block.classList?.contains('trama-busy') && !block.__tramaSeenBusy) {
                    block.__tramaSeenBusy = true
                    const bar = getComputedStyle(block, '::before')

                    window.__tramaBusy.push({
                        name: block.getAttribute('wire:name') ?? '',
                        skeleton: block.classList.contains('trama-skeleton') || block.querySelector('.trama-skeleton') !== null,
                        ariaBusy: block.getAttribute('aria-busy'),
                        inert: block.firstElementChild?.hasAttribute('inert') ?? false,
                        bar: bar.height + ' ' + bar.animationName,
                        others: document.querySelectorAll('.trama-busy').length - 1,
                    })
                } else if (block.classList && !block.classList.contains('trama-busy')) {
                    block.__tramaSeenBusy = false
                }
            })).observe(document.body, { attributes: true, attributeFilter: ['class'], subtree: true })
        })()
    JS);
}

it('says a table is busy while a slow answer is on its way, that table alone, and stops when it arrives', function (): void {
    // Every answer of the events is slow, the first one included: the page waits for it, and so does the next page.
    Http::fake(['*/events*' => function () {
        usleep(900_000);

        return Http::response(['items' => [['id' => 'e1', 'description' => 'Came back', 'customer' => ['id' => '1', 'label' => 'Ada Lovelace']]], '_meta' => ['pagination' => ['next_cursor' => '2', 'previous_cursor' => null, 'page_size' => 10]]]);
    }]);
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])->record(CustomerSource::class, '1')->withPage(),
        $block->table(EventTable::class)->withPage(),
    ]);

    $page = openTheLayout('/layout/any');
    until($page, 'window.Livewire !== undefined && window.Livewire.all().filter((component) => component.name !== "trama-page-over-host").length === 2', 'Livewire took the blocks in hand');
    watchBusy($page);

    $page->click('.fi-pagination-next-btn');
    until($page, 'window.__tramaBusy.length > 0 && document.querySelector(".trama-busy") === null', 'the table said it was busy, and the answer arrived');

    // While it waited: the table alone, busy for a screen reader, its controls out of reach, and a bar along its top that moves.
    expect($page->script('window.__tramaBusy'))->toBe([['name' => 'trama-table-block', 'skeleton' => false, 'ariaBusy' => 'true', 'inert' => true, 'bar' => '2px trama-busy', 'others' => 0]])
        // Once it arrived, nothing of it is left.
        ->and($page->script('document.querySelector(".fi-ta").getAttribute("aria-busy")'))->toBeNull()
        ->and($page->script('document.querySelector(".fi-ta-ctn").hasAttribute("inert")'))->toBeFalse();

    // A picture of how it looks while busy, for whoever reviews it: a click waits for the answer, so the mark is set by hand.
    if (is_dir(__DIR__.'/Screenshots/9b6')) {
        $page->script('document.querySelector(".fi-ta").classList.add("trama-busy")');
        $page->page()->screenshot(fullPage: false, filename: '9b6/table-busy');
        $page->script('document.querySelector(".fi-ta").classList.remove("trama-busy")');
    }

    $page->assertNoJavaScriptErrors();
});

it('shows nothing busy for a quick answer', function (): void {
    Http::fake(['*/events*' => Http::response(['items' => [['id' => 'e1', 'description' => 'Came back', 'customer' => ['id' => '1', 'label' => 'Ada Lovelace']]], '_meta' => ['pagination' => ['next_cursor' => '2', 'previous_cursor' => '1', 'page_size' => 10]]])]);
    config()->set('layout-blocks', static fn ($block): array => [$block->table(EventTable::class)->withPage()]);

    $page = openTheLayout('/layout/any');
    until($page, 'window.Livewire !== undefined && window.Livewire.all().filter((component) => component.name !== "trama-page-over-host").length === 1', 'Livewire took the block in hand');
    watchBusy($page);

    // How long each request of the block took, from the moment it left to the moment its answer was drawn.
    $page->script('(() => { window.__tramaTook = []; window.Livewire.hook("commit", ({ succeed }) => { const left = performance.now(); succeed(() => window.__tramaTook.push(performance.now() - left)) }) })()');

    // A machine under load may take longer than 150 ms for any answer: the clicks go on until one answer was quick.
    foreach (range(1, 8) as $try) {
        $page->script('window.__tramaBusy = []');
        $page->click($try % 2 === 1 ? '.fi-pagination-next-btn' : '.fi-pagination-previous-btn');
        until($page, "window.__tramaTook.length === {$try}", 'the answer was drawn');

        if ($page->script("window.__tramaTook[{$try} - 1] < 120") === true) {
            expect($page->script('window.__tramaBusy'))->toBe([]);

            return;
        }
    }

    throw new LogicException('No answer came under 120 ms in eight tries: this machine is too slow to tell a quick answer from a slow one.');
});

it('says a block is busy during its first load when it comes into sight, and during "Try again"', function (): void {
    $answers = 0;
    Http::fake(['*/events*' => function () use (&$answers) {
        usleep(700_000);

        return $answers++ === 0 ? Http::response(['title' => 'Database exploded'], 500) : Http::response(['items' => [], '_meta' => ['pagination' => ['next_cursor' => null, 'previous_cursor' => null, 'page_size' => 10]]]);
    }]);
    // The events below a long list of customers: they load when the person scrolls to them.
    config()->set('layout-blocks', static fn ($block): array => [$block->table(CustomerTable::class)->withPage(), $block->table(EventTable::class)]);

    $page = openTheLayout('/layout/any');
    until($page, 'window.Livewire !== undefined && document.querySelector(".trama-skeleton") !== null', 'the skeleton of the events is drawn');
    watchBusy($page);

    $page->script('document.querySelector(".trama-skeleton").scrollIntoView()');
    until($page, 'document.querySelector(".trama-block-failed") !== null', 'the events failed');

    $page->click('.trama-block-failed-retry');
    until($page, 'document.querySelector(".trama-block-failed") === null && document.querySelector(".trama-busy") === null', 'the events drew');

    expect(array_map(static fn (array $busy): array => [$busy['skeleton'], $busy['ariaBusy'], $busy['bar']], $page->script('window.__tramaBusy')))->toBe([
        // Its first load: the skeleton, with its bar.
        [true, 'true', '2px trama-busy'],
        // "Try again".
        [false, 'true', '2px trama-busy'],
    ]);

    $page->assertNoJavaScriptErrors();
});

it('gives every field of the filters one height in one row, the (i) by the label, and the buttons right after the last field', function (string $scheme): void {
    $page = visit('/admin/_trama/gallery/table-filters', ['colorScheme' => $scheme])->resize(1680, 900);
    until($page, 'document.querySelector(".trama-hint") !== null && window.Livewire !== undefined', 'the filters are drawn');

    $row = $page->script(<<<'JS'
        (() => {
            const filters = document.querySelector('.trama-ta-filters')
            const grid = filters.querySelector('.trama-ta-filters-fields')
            const controls = [...grid.querySelectorAll(':scope > .fi-fo-field .fi-input-wrp')].map((control) => control.getBoundingClientRect())
            const buttons = filters.querySelector('.trama-ta-filters-buttons').getBoundingClientRect()
            const last = controls[controls.length - 1]

            return {
                count: controls.length,
                heights: [...new Set(controls.map((control) => Math.round(control.height)))].length,
                tops: [...new Set(controls.map((control) => Math.round(control.top)))].length,
                buttonsAfterTheLast: buttons.left > last.right && Math.round(buttons.bottom) === Math.round(last.bottom),
            }
        })()
    JS);

    expect($row)->toBe(['count' => 3, 'heights' => 1, 'tops' => 1, 'buttonsAfterTheLast' => true]);

    if (is_dir(__DIR__.'/Screenshots/9b6')) {
        $page->page()->screenshot(fullPage: false, filename: "9b6/filters-{$scheme}");
    }
})->with(['light', 'dark']);

it('draws a flush section with its block from edge to edge: no padding, no frame of the block, a line between two', function (): void {
    $page = visit('/admin/_trama/gallery/grid')->resize(1280, 900);
    $page->assertSee('A flush section with two blocks');

    $flush = $page->script(<<<'JS'
        (() => {
            const sections = [...document.querySelectorAll('.trama-section-flush')]
            const body = sections[1].querySelector('.fi-section-content')
            const table = sections[0].querySelector('.fi-ta-ctn')

            return {
                count: sections.length,
                padding: getComputedStyle(sections[0].querySelector('.fi-section-content')).paddingTop,
                tableEdges: Math.round(table.getBoundingClientRect().width) === Math.round(sections[0].querySelector('.fi-section-content').getBoundingClientRect().width),
                tableShadow: getComputedStyle(table).boxShadow,
                line: getComputedStyle(body.children[1]).borderTopWidth,
            }
        })()
    JS);

    expect($flush)->toBe(['count' => 2, 'padding' => '0px', 'tableEdges' => true, 'tableShadow' => 'none', 'line' => '1px']);

    if (is_dir(__DIR__.'/Screenshots/9b6')) {
        $page->page()->screenshot(fullPage: true, filename: '9b6/flush-sections');
    }
});

it('shows the tooltip of an (i) on hover and on focus by the keyboard, read as its description, and closes it with Escape', function (string $scheme): void {
    $page = visit('/admin/_trama/gallery/text-field', ['colorScheme' => $scheme])->resize(1280, 900);
    until($page, 'document.querySelector(".trama-hint") !== null', 'the (i) is drawn');

    if (is_dir(__DIR__.'/Screenshots/9b6') && $scheme === 'light') {
        $page->page()->screenshot(fullPage: true, filename: '9b6/fields-hint-prefix-suffix');
    }

    $page->hover('.trama-hint');
    until($page, 'document.querySelector("#trama-tooltip:not([hidden])") !== null', 'the tooltip opened');

    expect($page->script('document.querySelector("#trama-tooltip").innerText'))->toBe('Lower case letters and dashes: it goes in the address.')
        ->and($page->script('document.querySelector("#trama-tooltip").getAttribute("role")'))->toBe('tooltip')
        ->and($page->script('document.querySelector(".trama-hint").getAttribute("aria-describedby")'))->toBe('slug-hint');

    if (is_dir(__DIR__.'/Screenshots/9b6')) {
        $page->page()->screenshot(fullPage: false, filename: "9b6/tooltip-open-{$scheme}");
    }

    $page->script('document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }))');

    expect($page->script('document.querySelector("#trama-tooltip").hidden'))->toBeTrue();

    // By the keyboard: the focus that shows, as the Tab key gives it.
    $page->script('document.querySelector(".trama-hint").focus({ focusVisible: true })');
    until($page, 'document.querySelector("#trama-tooltip:not([hidden])") !== null', 'the tooltip opened on focus');

    $page->script('document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }))');

    expect($page->script('document.querySelector("#trama-tooltip").hidden'))->toBeTrue()
        // The (i) keeps its own description when the tooltip closes.
        ->and($page->script('document.querySelector(".trama-hint").getAttribute("aria-describedby")'))->toBe('slug-hint');

    $page->assertNoJavaScriptErrors();
})->with(['light', 'dark']);

it('keeps a long chosen value on one line in a box of one height, ending in an ellipsis, whole in a tooltip', function (): void {
    $page = visit('/admin/_trama/gallery/select')->resize(1280, 900);
    until($page, 'document.querySelectorAll(".fi-select-input-value-ctn > span").length > 2', 'the selects are drawn');

    $long = $page->script(<<<'JS'
        (() => {
            const value = [...document.querySelectorAll('.fi-select-input-value-ctn > span')].find((span) => span.textContent.includes('the-weaving-machine'))
            const box = value.closest('.fi-input-wrp')
            const short = [...document.querySelectorAll('.fi-select-input-value-ctn > span')].find((span) => span.textContent.trim() === 'Company').closest('.fi-input-wrp')

            return {
                oneLine: value.getBoundingClientRect().height < 30,
                cut: value.scrollWidth > value.clientWidth,
                ellipsis: getComputedStyle(value).textOverflow,
                sameHeight: Math.round(box.getBoundingClientRect().height) === Math.round(short.getBoundingClientRect().height),
            }
        })()
    JS);

    expect($long)->toBe(['oneLine' => true, 'cut' => true, 'ellipsis' => 'ellipsis', 'sameHeight' => true]);

    $page->script('(() => { const value = [...document.querySelectorAll(".fi-select-input-value-ctn > span")].find((span) => span.textContent.includes("the-weaving-machine")); value.dispatchEvent(new MouseEvent("mouseover", { bubbles: true })) })()');
    until($page, 'document.querySelector("#trama-tooltip:not([hidden])") !== null', 'the tooltip opened');

    expect($page->script('document.querySelector("#trama-tooltip").innerText'))->toBe('acme/the-weaving-machine-of-the-north-workshop-and-its-many-threads');

    if (is_dir(__DIR__.'/Screenshots/9b6')) {
        $page->page()->screenshot(fullPage: false, filename: '9b6/select-long-value');
    }
});

it('keeps the first row of a table where its skeleton drew it, with the labels of its filters above or inside', function (bool $inside): void {
    Http::fake(['*/customers*' => function () {
        usleep(900_000);

        return Http::response(['items' => [['id' => '1', 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'blocked' => false, 'billing_address' => ['zip_code' => '1', 'street' => 'S', 'city' => 'Lisbon'], 'group' => null, 'created_at' => '2026-01-01T09:00:00Z']], '_meta' => ['pagination' => ['total' => 1, 'page' => 1, 'page_size' => 10, 'total_pages' => 1]]]);
    }]);
    config()->set('sized-table', static function (TableConfig $config) use ($inside): TableConfig {
        $config->request->pageSize(10);

        if ($inside) {
            $config->filters->applyOnChange()->labelsInside();
        }

        return $config;
    });
    config()->set('layout-blocks', static fn ($block): array => [$block->table(SizedTable::class)]);

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelector(".trama-skeleton .fi-ta-row") !== null', 'the skeleton is drawn');

    $before = $page->script('Math.round(document.querySelector(".fi-ta-row").getBoundingClientRect().top + window.scrollY)');

    until($page, 'document.querySelector(".trama-skeleton") === null', 'the table loaded');

    expect($page->script('Math.round(document.querySelector(".fi-ta-row").getBoundingClientRect().top + window.scrollY)'))->toBe($before);
})->with(['labels above' => [false], 'labels inside' => [true]]);

it('gives the items of a grid that stretches the height of the tallest, frames and all, and leaves other grids alone', function (bool $stretch): void {
    config()->set('layout-blocks', static function ($block) use ($stretch): array {
        $columns = $block->grid([
            $block->section([$block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])->record(CustomerSource::class, '1')])->title('Short'),
            $block->section([$block->display(fn (DisplayFactory $display, Customer $customer): array => [
                $display->text($customer->name)->label('Name'),
                $display->text($customer->email)->label('Email'),
                $display->text($customer->id)->label('Id'),
                $display->text($customer->name)->label('Again'),
            ])->record(CustomerSource::class, '1')])->title('Tall')->span(3, from: Screen::Medium),
        ])->columns(4, from: Screen::Medium);

        return [($stretch ? $columns->verticalAlignment(VerticalAlignment::Stretch) : $columns)->withPage()];
    });

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelectorAll(".trama-grid > .trama-grid-item > .fi-section .trama-display").length === 2', 'the two sections and their displays');

    $heights = $page->script('[...document.querySelectorAll(".trama-grid > .trama-grid-item > .fi-section")].map((section) => Math.round(section.getBoundingClientRect().height))');
    // What grows is the frame of the section and the frame of the display inside it.
    $displays = $page->script('[...document.querySelectorAll(".trama-grid > .trama-grid-item > .fi-section .trama-display")].map((display) => Math.round(display.getBoundingClientRect().height))');

    expect($heights)->toHaveCount(2);

    if ($stretch) {
        expect($heights[0])->toBe($heights[1]);
    } else {
        expect($heights[0])->toBeLessThan($heights[1]);
    }

    expect($displays[0] < $displays[1])->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->with(['stretched' => [true], 'by default' => [false]]);

it('draws no box around a display with no section, its values one under the other and a row straight in it, and one box, the one of the section, around a display in a section', function (int $width): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [
            $display->text($customer->name)->label('Name'),
            $display->text($customer->email)->label('Email'),
            $display->row([$display->text('Lives in'), $display->text($customer->billingAddress->city)]),
            $display->stack([$display->text('Customer'), $display->text('Since 2026')]),
        ])->record(CustomerSource::class, '1')->withPage(),
        $block->section([
            $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->text($customer->name)->label('Name')])->record(CustomerSource::class, '1')->withPage(),
        ])->title('In a section'),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-display-value").length === 3', 'the two displays');

    $drawn = $page->script(<<<'JS'
        (() => {
            const [alone, inASection] = [...document.querySelectorAll('.trama-display')]
            // Whether an element draws a box of its own: a background, a shadow, a line around it, or room kept inside it.
            const box = (element) => { const style = getComputedStyle(element); return style.backgroundColor !== 'rgba(0, 0, 0, 0)' || style.boxShadow !== 'none' || style.outlineStyle !== 'none' || parseFloat(style.borderTopWidth) > 0 || parseFloat(style.paddingTop) > 0 || parseFloat(style.paddingLeft) > 0 }
            const content = alone.querySelector('.trama-display-content')
            const items = [...content.children].map((item) => item.getBoundingClientRect())
            const row = content.querySelector(':scope > .trama-row')
            const stack = content.querySelector(':scope > .trama-stack')
            const sides = (container) => [...container.children].map((item) => { const at = item.getBoundingClientRect(); return [Math.round(at.left), Math.round(at.top)] })

            return {
                boxes: [alone, content, inASection, inASection.querySelector('.trama-display-content')].map(box),
                // What draws a box from the display in the section up to the page: the section, once.
                boxesAround: (() => { let count = 0; for (let at = inASection.parentElement; at !== null && !at.matches('.fi-page-content'); at = at.parentElement) { if (getComputedStyle(at).boxShadow !== 'none' || getComputedStyle(at).backgroundColor !== 'rgba(0, 0, 0, 0)') { count++ } } return count })(),
                sections: document.querySelectorAll('.trama-section').length,
                kinds: [...content.children].map((item) => item.className.split(' ')[0] + (item.matches('.trama-row') ? ' row' : item.matches('.trama-stack') ? ' stack' : '')),
                sameLeft: items.every((item) => Math.abs(item.left - items[0].left) < 1),
                oneUnderTheOther: items.every((item, position) => position === 0 || item.top >= items[position - 1].bottom),
                gap: items[1].top - items[0].bottom,
                row: sides(row),
                stack: sides(stack),
            }
        })()
    JS);

    expect($drawn['boxes'])->toBe([false, false, false, false])
        ->and($drawn['boxesAround'])->toBe(1)
        ->and($drawn['sections'])->toBe(1)
        // Two values, each an item of its own, then the row and the stack, straight in the display.
        ->and($drawn['kinds'])->toBe(['trama-display-value', 'trama-display-value', 'trama-container row', 'trama-container stack'])
        ->and($drawn['sameLeft'])->toBeTrue()
        ->and($drawn['oneUnderTheOther'])->toBeTrue()
        // The space a stack gives in a display.
        ->and(round($drawn['gap']))->toBe(24.0)
        // The row side by side, the stack one under the other.
        ->and($drawn['row'][1][0])->toBeGreaterThan($drawn['row'][0][0])
        ->and($drawn['row'][1][1])->toBe($drawn['row'][0][1])
        ->and($drawn['stack'][1][0])->toBe($drawn['stack'][0][0])
        ->and($drawn['stack'][1][1])->toBeGreaterThan($drawn['stack'][0][1]);

    $page->assertNoJavaScriptErrors();
})->with(['a wide screen' => [1280], 'a narrow phone' => [320]]);

it('gives a section its columns from the screen it says, on a page and in a display: an item over two of them, and one column under that screen', function (string $place, int $width, bool $columns): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->section([
            $factory->text('Acme Loom')->span(2, from: Screen::Medium),
            $factory->text('Lisbon'),
            $factory->text('Since 1890')->start(3, from: Screen::Medium),
        ])->columns(3, from: Screen::Medium)->title('Customer'),
    ], $width);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-section-content > .trama-grid-item").length === 3 && '.contentLoaded(), 'the section and its three items');

    [$section] = gridsAcross($page, '.fi-page-content');
    [$name, $city, $since] = $section['items'];

    if ($columns) {
        expect($section['tracks'])->toHaveCount(3)
            // Three equal columns.
            ->and(abs(($section['tracks'][0][1] - $section['tracks'][0][0]) - ($section['tracks'][2][1] - $section['tracks'][2][0])))->toBeLessThan(1)
            // The name over the first two, the city in the third, beside it; what begins at the third stands under the city.
            ->and(takesWhole([$name['left'], $name['right']], [$section['tracks'][0][0], $section['tracks'][1][1]]))->toBeTrue()
            ->and(takesWhole([$city['left'], $city['right']], $section['tracks'][2]))->toBeTrue()
            ->and(abs($city['top'] - $name['top']))->toBeLessThan(1)
            ->and(takesWhole([$since['left'], $since['right']], $section['tracks'][2]))->toBeTrue()
            ->and($since['top'])->toBeGreaterThan($name['bottom'] - 1);
    } else {
        // One column: each item the whole of it, one under the other, in the written order.
        expect($section['tracks'])->toHaveCount(1);

        foreach ([$name, $city, $since] as $item) {
            expect(takesWhole([$item['left'], $item['right']], $section['tracks'][0]))->toBeTrue();
        }

        expect($city['top'])->toBeGreaterThan($name['bottom'] - 1)
            ->and($since['top'])->toBeGreaterThan($city['bottom'] - 1);
    }

    // The section is the box, in both places: its body keeps room around what it holds.
    expect($section['left'] - $section['box'][0])->toBeGreaterThan(8);

    $page->assertNoJavaScriptErrors();
})->with([
    'in a display, on a wide screen' => ['a display', 1280, true],
    'in a display, on a narrow phone' => ['a display', 320, false],
    'on a page, on a wide screen' => ['a page', 1280, true],
    'on a page, on a narrow phone' => ['a page', 320, false],
]);

it('draws a line across the whole of its place in a section and in a stack at the center or at the right, where an item is as wide as what it holds', function (string $place, HorizontalAlignment $alignment): void {
    $page = onAPageOrInADisplay($place, static fn ($factory): array => [
        $factory->section([$factory->text('Acme'), $factory->separator()->spanFull(), $factory->text('Loom')])->columns(2)->horizontalAlignment($alignment),
        $factory->stack([$factory->text('Acme'), $factory->separator(), $factory->text('Loom')])->horizontalAlignment($alignment),
    ], 800);
    until($page, 'document.querySelectorAll(".fi-page-content .trama-piece-separator").length === 2 && '.contentLoaded(), 'the two lines');

    [$section] = gridsAcross($page, '.fi-page-content');
    [$stack] = containersAcross($page);
    $lines = (array) $page->script('[...document.querySelectorAll(".fi-page-content .trama-piece-separator")].map((line) => { const box = line.getBoundingClientRect(); return [box.left, box.right] })');

    expect(takesWhole($lines[0], [$section['left'], $section['right']]))->toBeTrue()
        ->and(takesWhole($lines[1], [$stack['left'], $stack['right']]))->toBeTrue()
        ->and($lines[0][1] - $lines[0][0])->toBeGreaterThan(200);

    $page->assertNoJavaScriptErrors();
})->with(['in a display' => ['a display'], 'on a page' => ['a page']])->with(['in the center' => [HorizontalAlignment::Center], 'at the right' => [HorizontalAlignment::Right]]);

it('places a long name beside its avatar in a row, never under it, the avatar at its first line, in its middle or at its last line as the row says', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [
            $display->section([
                $display->row([$display->avatar(null, 'Ada Lovelace')->size(Size::Large), $display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)])->gap(Size::Small),
                $display->row([$display->avatar(null, 'Ada Lovelace')->size(Size::Large), $display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)])->gap(Size::Small)->verticalAlignment(VerticalAlignment::Center),
                $display->row([$display->avatar(null, 'Ada Lovelace')->size(Size::Large), $display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)])->gap(Size::Small)->verticalAlignment(VerticalAlignment::Bottom),
            ])->columns(3),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelectorAll(".trama-row").length === 3', 'the three rows');

    // For each: the avatar, the text and each of its lines.
    $placed = $page->script('[...document.querySelectorAll(".trama-row")].map((row) => { const avatar = row.querySelector(".trama-avatar").getBoundingClientRect(); const text = row.lastElementChild; const range = document.createRange(); range.selectNodeContents(text); const lines = [...range.getClientRects()]; const box = text.getBoundingClientRect(); return { avatarRight: avatar.right, avatarTop: avatar.top, avatarMiddle: (avatar.top + avatar.bottom) / 2, avatarBottom: avatar.bottom, linesLeft: Math.min(...lines.map((line) => line.left)), lines: new Set(lines.map((line) => Math.round(line.top))).size, top: box.top, middle: (box.top + box.bottom) / 2, bottom: box.bottom } })');

    expect($placed)->toHaveCount(3);

    foreach ($placed as $value) {
        // The name breaks, and every line of it is to the right of the avatar.
        expect($value['lines'])->toBeGreaterThan(1)
            ->and($value['linesLeft'])->toBeGreaterThanOrEqual($value['avatarRight']);
    }

    expect(abs($placed[0]['avatarTop'] - $placed[0]['top']))->toBeLessThan(2)
        ->and(abs($placed[1]['avatarMiddle'] - $placed[1]['middle']))->toBeLessThan(2)
        ->and(abs($placed[2]['avatarBottom'] - $placed[2]['bottom']))->toBeLessThan(2);

    $page->assertNoJavaScriptErrors();
});

it('places a text and its label in the center of its room by its stack, and each line of a text that breaks', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [
            $display->section([
                $display->stack([$display->text('Ada')->label('A short text')])->horizontalAlignment(HorizontalAlignment::Center),
                $display->stack([$display->text('The shuttle jams on a long thread when the loom runs for hours')->label('A text that breaks')])->horizontalAlignment(HorizontalAlignment::Center),
                $display->stack([$display->text('Acme')->label('At the right')])->horizontalAlignment(HorizontalAlignment::Right),
            ])->columns(3),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelectorAll(".trama-display-value").length === 3', 'the three texts');

    $placed = $page->script('[...document.querySelectorAll(".trama-grid-item")].map((item) => { const room = item.getBoundingClientRect(); const value = item.querySelector(".trama-display-value"); const dd = value.querySelector(".trama-display-text"); const range = document.createRange(); range.selectNodeContents(dd); const lines = [...range.getClientRects()].filter((line) => line.width > 0); const row = dd.querySelector(".trama-row"); const group = document.createRange(); if (row) { group.setStartBefore(row.firstChild); group.setEndAfter(row.lastChild); } const together = row ? group.getBoundingClientRect() : null; const label = value.querySelector(".trama-display-label"); const labelRange = document.createRange(); labelRange.selectNodeContents(label); const text = labelRange.getBoundingClientRect(); return { room: [room.left, room.right], label: [text.left, text.right], start: together ? together.left : Math.min(...lines.map((line) => line.left)), end: together ? together.right : Math.max(...lines.map((line) => line.right)), lines: [...new Set(lines.map((line) => Math.round(line.top)))].map((top) => { const same = lines.filter((line) => Math.round(line.top) === top); return [Math.min(...same.map((line) => line.left)), Math.max(...same.map((line) => line.right))] }) } })');

    $centered = static fn (array $box, array $room): bool => abs(($box[0] - $room[0]) - ($room[1] - $box[1])) < 2;

    // A short text in the center; the label too.
    expect($centered([$placed[0]['start'], $placed[0]['end']], $placed[0]['room']))->toBeTrue()
        ->and($centered($placed[0]['label'], $placed[0]['room']))->toBeTrue()
        // A text that breaks: more than one line, each in the center.
        ->and(count($placed[1]['lines']))->toBeGreaterThan(1)
        ->and(array_filter($placed[1]['lines'], static fn (array $line): bool => ! $centered($line, $placed[1]['room'])))->toBe([])
        // At the right: the text and the label end where the room ends.
        ->and(abs($placed[2]['end'] - $placed[2]['room'][1]))->toBeLessThan(1)
        ->and(abs($placed[2]['label'][1] - $placed[2]['room'][1]))->toBeLessThan(1);

    $page->assertNoJavaScriptErrors();
});

it('draws the grey bar of a text that loads where it will be, at the left, in the center and at the right, with the width it has at the left', function (): void {
    Http::fake(['*/customers/1*' => function () {
        usleep(1_500_000);

        return Http::response(['id' => '1', 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'blocked' => false, 'billing_address' => ['zip_code' => '1', 'street' => 'S', 'city' => 'Lisbon'], 'group' => null, 'created_at' => '2026-01-01T09:00:00Z']);
    }]);
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
            $display->section([
                $display->stack([$display->text($customer?->name)->label('At the left')]),
                $display->stack([$display->text($customer?->name)->label('In the center')])->horizontalAlignment(HorizontalAlignment::Center),
                $display->stack([$display->text($customer?->name)->label('At the right')])->horizontalAlignment(HorizontalAlignment::Right),
            ])->columns(3),
        ])->record(CustomerSource::class, '1'),
    ]);

    $page = openTheLayout('/layout/any');
    until($page, 'document.querySelectorAll(".trama-display.trama-skeleton .trama-skeleton-bar").length === 3', 'the skeleton of the display');

    $bars = $page->script('[...document.querySelectorAll(".trama-grid-item")].map((item) => { const room = item.getBoundingClientRect(); const bar = item.querySelector(".trama-skeleton-bar").getBoundingClientRect(); return { width: bar.width, height: bar.height, left: bar.left - room.left, right: room.right - bar.right } })');

    expect($bars)->toHaveCount(3)
        // The same bar in the three: as wide as at the left, and as tall as a line, never a thin line.
        ->and(abs($bars[1]['width'] - $bars[0]['width']))->toBeLessThan(1)
        ->and(abs($bars[2]['width'] - $bars[0]['width']))->toBeLessThan(1)
        ->and($bars[0]['width'])->toBeGreaterThan(100)
        ->and($bars[0]['height'])->toBeGreaterThan(10)
        // Where the text will be: at the left, in the center, at the right of its room.
        ->and($bars[0]['left'])->toBeLessThan(1)
        ->and(abs($bars[1]['left'] - $bars[1]['right']))->toBeLessThan(2)
        ->and($bars[2]['right'])->toBeLessThan(1);

    $page->assertNoJavaScriptErrors();
});

/**
 * A page with columns in twos, a picture in the first cell and a text in
 * the second: a grid on the page itself, and in a display, which has no
 * grid, sections of two columns, each with the horizontal alignment its key
 * says. The body of a section is a grid, and is measured as one.
 *
 * @return array<string, array{cell: float, items: list<array{left: float, right: float, width: float}>, picture: array{left: float, right: float}, lines: list<float>, textAlign: string}>
 */
function gridsByAlignment(int $width): array
{
    $pair = static fn ($place, string $text = 'Acme Loom'): array => [$place->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small), $place->text($text)];

    config()->set('layout-blocks', static fn ($block): array => [
        $block->grid($pair($block))->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
        $block->display(fn (DisplayFactory $display): array => [
            $display->section($pair($display))->columns(2),
            $display->section($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Left),
            $display->section($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
            $display->section($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Right),
            $display->section($pair($display))->columns(2)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
            $display->section([$display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small), $display->text('Acme Loom')->horizontalAlignment(HorizontalAlignment::Right)])
                ->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
        ])->record(CustomerSource::class, '1')->withPage(),
    ]);

    $page = openTheLayout('/layout/any', $width);
    until($page, 'document.querySelectorAll(".trama-grid").length === 7 && [...document.querySelectorAll(".trama-grid img")].every((picture) => picture.complete && picture.naturalWidth > 0)', 'the seven grids and their pictures');

    $measured = $page->script(<<<'JS'
        [...document.querySelectorAll('.trama-grid')].map((grid) => {
            const style = getComputedStyle(grid)
            const outer = grid.getBoundingClientRect()
            // The room of the items: the body of a section keeps a padding around them, a grid none.
            const box = { left: outer.left + parseFloat(style.paddingLeft), right: outer.right - parseFloat(style.paddingRight) }
            box.width = box.right - box.left
            const gap = parseFloat(style.columnGap)
            const cell = (box.width - gap) / 2
            const text = grid.children[1]
            const range = document.createRange()
            range.selectNodeContents(text)
            const lines = [...range.getClientRects()].filter((line) => line.width > 0)
            const picture = grid.children[0].querySelector('img').getBoundingClientRect()

            // Every measure from the left edge of the cell it is in: the first for the picture, the second for the text.
            return {
                cell,
                items: [...grid.children].map((item, position) => { const at = item.getBoundingClientRect(); const from = box.left + position * (cell + gap); return { left: at.left - from, right: from + cell - at.right, width: at.width } }),
                picture: { left: picture.left - box.left, right: box.left + cell - picture.right },
                lines: [Math.min(...lines.map((line) => line.left)) - (box.left + cell + gap), box.right - Math.max(...lines.map((line) => line.right))],
                textAlign: getComputedStyle(text.querySelector('.trama-text-aligned') ?? text).textAlign,
            }
        })
    JS);

    $page->assertNoJavaScriptErrors();

    return array_combine(['on a page, center', 'none', 'left', 'center', 'right', 'center from medium', 'center, a text at the right'], $measured);
}

it('places each item of a grid in its cell by its horizontal alignment, a picture too: as wide as what it holds in the center and at the right, filling its cell at the left or with none', function (): void {
    $grids = gridsByAlignment(1280);

    // With nothing written, and at the left: each item fills its cell, the picture and the text at its left.
    foreach (['none', 'left'] as $filled) {
        foreach ($grids[$filled]['items'] as $item) {
            expect(abs($item['width'] - $grids[$filled]['cell']))->toBeLessThan(1);
        }

        expect($grids[$filled]['picture']['left'])->toBeLessThan(1)
            ->and($grids[$filled]['picture']['right'])->toBeGreaterThan(100)
            ->and($grids[$filled]['lines'][0])->toBeLessThan(1);
    }

    // In the center, in a display and on a page: each item as wide as what it holds, in the middle of its cell.
    foreach (['center', 'on a page, center'] as $centered) {
        foreach ($grids[$centered]['items'] as $item) {
            expect($item['width'])->toBeLessThan($grids[$centered]['cell'] / 2)
                ->and($item['left'])->toBeGreaterThan(50)
                ->and(abs($item['left'] - $item['right']))->toBeLessThan(2);
        }

        expect(abs($grids[$centered]['picture']['left'] - $grids[$centered]['picture']['right']))->toBeLessThan(2)
            ->and($grids[$centered]['picture']['left'])->toBeGreaterThan(50)
            ->and(abs($grids[$centered]['lines'][0] - $grids[$centered]['lines'][1]))->toBeLessThan(2);
    }

    // At the right: each item as wide as what it holds, at the right edge of its cell.
    foreach ($grids['right']['items'] as $item) {
        expect($item['width'])->toBeLessThan($grids['right']['cell'] / 2)
            ->and($item['right'])->toBeLessThan(1);
    }

    expect($grids['right']['picture']['right'])->toBeLessThan(1)
        ->and($grids['right']['picture']['left'])->toBeGreaterThan(100)
        ->and($grids['right']['lines'][1])->toBeLessThan(1);
});

it('places at the right of its cell an item of a grid in the center that says Right, as wide as what it holds, and leaves the picture beside it in the middle of its own', function (): void {
    $grid = gridsByAlignment(1280)['center, a text at the right'];

    expect($grid['textAlign'])->toBeIn(['right', 'end'])
        ->and($grid['items'][1]['width'])->toBeLessThan($grid['cell'] / 2)
        ->and($grid['items'][1]['right'])->toBeLessThan(1)
        ->and($grid['items'][1]['left'])->toBeGreaterThan(100)
        // The picture says nothing: the grid places it.
        ->and(abs($grid['items'][0]['left'] - $grid['items'][0]['right']))->toBeLessThan(2);
});

it('places the items of a grid from the screen its horizontal alignment says, and not under it', function (int $width, bool $centered): void {
    $grid = gridsByAlignment($width)['center from medium'];

    if ($centered) {
        expect(abs($grid['picture']['left'] - $grid['picture']['right']))->toBeLessThan(2)
            ->and($grid['picture']['left'])->toBeGreaterThan(50)
            ->and($grid['items'][0]['width'])->toBeLessThan($grid['cell'] / 2);
    } else {
        expect($grid['picture']['left'])->toBeLessThan(1)
            ->and($grid['picture']['right'])->toBeGreaterThan(50)
            ->and(abs($grid['items'][0]['width'] - $grid['cell']))->toBeLessThan(1)
            ->and($grid['lines'][0])->toBeLessThan(1);
    }
})->with([
    'from Screen::Medium up' => [1280, true],
    'under Screen::Medium' => [700, false],
]);

it('lays a grid out by the screen: spans and starts from the screen they say, and everything stacked on a phone', function (int $width, array $expected): void {
    $page = visit('/admin/_trama/gallery/grid')->resize($width, 900);
    $page->assertSee('start(): an item begins at the third column');

    $measured = $page->script(<<<'JS'
        (() => {
            const caseOf = (title) => [...document.querySelectorAll('.trama-gallery-case')].find((element) => element.innerText.includes(title))
            const started = caseOf('start(): an item begins at the third column').querySelector('.trama-grid')
            const spanned = caseOf('Screens over screens').querySelector('.trama-grid')
            const equal = caseOf('Three equal items in a grid of three').querySelector('.trama-grid')
            const [open, overdue] = [...started.children].map((item) => item.getBoundingClientRect())
            const box = started.getBoundingClientRect()
            const [wide, second] = [...spanned.children].map((item) => item.getBoundingClientRect())

            return {
                startsAtTheThird: Math.round(overdue.left - box.left) > Math.round(box.width * 0.6) && Math.round(open.top) === Math.round(overdue.top),
                firstTwoWide: Math.abs(wide.width - 2 * second.width) < 30,
                equalStacks: new Set([...equal.children].map((item) => Math.round(item.getBoundingClientRect().top))).size === 3,
            }
        })()
    JS);

    expect($measured)->toBe($expected);
})->with([
    // From Screen::Large: the grids have their columns, the item of the screens case two wide.
    'a large screen' => [1280, ['startsAtTheThird' => true, 'firstTwoWide' => true, 'equalStacks' => false]],
    // From Screen::Medium and under Screen::Large: the start holds, the item of the screens case is one column.
    'a medium screen' => [900, ['startsAtTheThird' => true, 'firstTwoWide' => false, 'equalStacks' => false]],
    // A phone: under Screen::Medium, every grid of the story stacks.
    'a phone' => [390, ['startsAtTheThird' => false, 'firstTwoWide' => false, 'equalStacks' => true]],
]);
