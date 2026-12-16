<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\DataContext;
use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Pages\GroupListPage;
use Trama\Tests\Fixtures\Pages\PickyPage;
use Trama\Tests\Fixtures\Pages\RecordResource;
use Trama\Tests\Fixtures\Pages\WrongPanel;
use Trama\Tests\Fixtures\RowClick\AboutPage;
use Trama\Tests\Fixtures\RowClick\LoomPage;
use Trama\Tests\Fixtures\RowClick\LoomPanel;
use Trama\Tests\Fixtures\RowClick\PlainLoomTable;
use Trama\Tests\Fixtures\RowClick\WrongLoomTable;

/*
 * A click on a row opens a page: a route may have any name between braces,
 * a table says where a click on a row leads, the values of the address are
 * written by name, and a row that opens a page is a link.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LoomPanel::routes());
});

/** What a panel written wrong is refused with, when it is registered. */
function refusalOfThePanel(WrongPanel $panel): string
{
    app()->bind(WrongPanel::class, fn (): WrongPanel => $panel);

    try {
        Route::middleware('web')->group(WrongPanel::routes());
    } catch (LogicException $refused) {
        return $refused->getMessage();
    }

    return 'It was not refused.';
}

/** The address a step written in a table of the panel of looms leads to. */
function addressAStepLeadsTo(OpenInPage $step): string
{
    return app(PageAddresses::class)->of(LoomPanel::class, $step, 'onRowClick() of [App\LoomTable]');
}

// A route with any name between braces

it('registers a route with any name between braces, in a resource and in the pages of a panel', function (): void {
    expect(refusalOfThePanel(new WrongPanel(resources: [RecordResource::class], pages: fn (RouteFactory $route): array => [
        $route->page('/groups/{group}/members/{member}', GroupListPage::class),
    ])))->toBe('It was not refused.');
});

it('opens a page whose address has two values, with its title written from them', function (): void {
    $this->get('/looms/north/jacquard')
        ->assertOk()
        ->assertSee('<h1 class="fi-header-heading">north/jacquard</h1>', escape: false);

    // The title read nothing: the record is asked for when its display is seen.
    expect(config('looms.found'))->toBeNull();
});

it('hands the values of the address to a block that loads apart, and to the source that block asks', function (): void {
    $html = seen('/looms/north/jacquard');

    // The reference was built by the block, in its own request, from the values of the address: the id the source was asked for.
    expect(config('looms.found'))->toBe(['north/jacquard'])
        // And the context the source was handed read the same values by their names.
        ->and($html)->toContain('asked from north for jacquard');
});

it('reads a value of the address as the person wrote it, whatever an address had to encode', function (): void {
    expect(seen('/looms/north/wide%20warp'))->toContain('<h1 class="fi-header-heading">north/wide warp</h1>', 'asked from north for wide warp');
});

it('keeps the addresses of the panel itself ahead of a route made of names between braces', function (): void {
    // "/looms/_trama/gallery" has the shape of "/looms/{workshop}/{loom}", and is still the gallery.
    $this->get('/looms/_trama/gallery')->assertRedirect();
});

// A page in one route

it('refuses the same page in two routes of a panel, when the panel is registered, naming the page and the two routes', function (): void {
    expect(refusalOfThePanel(new WrongPanel(pages: fn (RouteFactory $route): array => [
        $route->page('/groups', GroupListPage::class),
        $route->page('/teams/{team}', GroupListPage::class),
    ])))->toBe('The page ['.GroupListPage::class.'] is registered in two routes of the panel ['.WrongPanel::class.']: [/groups] and [/teams/{team}]. A page is registered in one route: whatever opens it finds its address by its class. Write a page class for each address.');
});

it('refuses an item of the menu that leads to a page whose address has a value to be written', function (): void {
    expect(refusalOfThePanel(new WrongPanel(
        pages: fn (RouteFactory $route): array => [$route->page('/groups/{group}', GroupListPage::class)],
        menu: fn (MenuFactory $menu): array => [$menu->item('A group', GroupListPage::class)],
    )))->toBe('The item [A group] of the menu of ['.WrongPanel::class.'] leads to ['.GroupListPage::class.'], whose route [/groups/{group}] has a name between braces. The menu has no value to give it: lead the item to a page whose route has none.');
});

// The next steps

it('builds the two next steps there are, and a step that opens a page keeps its values by their names', function (): void {
    $nextStep = new NextStepFactory;
    $step = $nextStep->openInPage(LoomPage::class, workshop: 'north', loom: 'jacquard');

    expect($step)->toBeInstanceOf(OpenInPage::class)
        ->and($step->pageClass)->toBe(LoomPage::class)
        ->and($step->values)->toBe(['workshop' => 'north', 'loom' => 'jacquard'])
        ->and($nextStep->doNothing())->toBeInstanceOf(DoNothing::class);
});

it('answers that a click does nothing, for a table that does not say', function (): void {
    expect(new PlainLoomTable()->onRowClick(new DataContext(null), new NextStepFactory))->toBeInstanceOf(DoNothing::class);
});

it('finds the route of a page by its class and builds its address with the values written by name, in any order', function (): void {
    $nextStep = new NextStepFactory;

    expect(addressAStepLeadsTo($nextStep->openInPage(LoomPage::class, workshop: 'north', loom: 'jacquard')))->toBe('/looms/north/jacquard')
        ->and(addressAStepLeadsTo($nextStep->openInPage(LoomPage::class, loom: 'wide warp', workshop: 'south')))->toBe('/looms/south/wide%20warp')
        ->and(addressAStepLeadsTo($nextStep->openInPage(AboutPage::class)))->toBe('/looms/about');
});

it('refuses a step that leaves out a name of the route, with the names of the route', function (): void {
    expect(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(LoomPage::class, workshop: 'north')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] opens ['.LoomPage::class.'] without [loom]. The route [/looms/{workshop}/{loom}] names: workshop, loom. Write each value of the address by its name in openInPage().');
});

it('refuses a step that writes a name the route does not have, with the names of the route', function (): void {
    expect(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(LoomPage::class, workshop: 'north', loom: 'jacquard', shuttle: 'left')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] gives ['.LoomPage::class.'] [shuttle], which the route [/looms/{workshop}/{loom}] does not have. The route names: workshop, loom. Write only the names the route has between braces.');
});

it('refuses values given to a page whose route has no name between braces', function (): void {
    expect(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(AboutPage::class, loom: 'jacquard')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] gives ['.AboutPage::class.'] the values [loom], and the route [/looms/about] has no name between braces. The route names: none. Take the values away, or write their names in the route.');
});

it('refuses a step that opens a page the panel registered in no route', function (): void {
    expect(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(PickyPage::class, loom: 'jacquard')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] opens ['.PickyPage::class.'], which the panel ['.LoomPanel::class.'] registered in no route, so it has no address and no names. Add its route to a resource, or to pages() of the panel.');
});

it('refuses a value written with no name, and an empty one', function (): void {
    expect(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(LoomPage::class, 'north', 'jacquard')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] gives ['.LoomPage::class.'] a value with no name. The route [/looms/{workshop}/{loom}] names: workshop, loom. Write each value by its name, as in openInPage(Page::class, name: $value).')
        ->and(fn () => addressAStepLeadsTo(new NextStepFactory()->openInPage(LoomPage::class, workshop: 'north', loom: '')))
        ->toThrow(LogicException::class, 'onRowClick() of [App\LoomTable] gives ['.LoomPage::class.'] an empty value for [loom], and an address has none. The route [/looms/{workshop}/{loom}] names: workshop, loom.');
});

it('says which table wrote the step, when a table is drawn with a step that is refused', function (): void {
    $this->withoutExceptionHandling();

    // The fault goes up through the view that draws the block, with its words whole.
    expect(fn () => $this->get('/looms/wrong'))
        ->toThrow('onRowClick() of ['.WrongLoomTable::class.'] opens ['.LoomPage::class.'] without [loom]. The route [/looms/{workshop}/{loom}] names: workshop, loom.');
});

// A row that opens a page is a link

/** The rows of the first table of a page, as they were drawn, without what Livewire writes between them. */
function rowsDrawnAt(string $address): string
{
    preg_match('/<tbody>(.*)<\/tbody>/s', (string) test()->get($address)->assertOk()->getContent(), $found);

    return trim(str_replace(['<!--[if BLOCK]><![endif]-->', '<!--[if ENDBLOCK]><![endif]-->'], '', $found[1] ?? ''));
}

/** A cell of a text, as a table draws it. */
function textCell(string $text, string $inTheCol = '', string $link = ''): string
{
    return "<td class=\"fi-ta-cell\"><div class=\"fi-ta-col\"{$inTheCol}>\n\n<div class=\"fi-ta-text fi-ta-text-item fi-size-sm\">{$text}</div>\n</div>{$link}</td>";
}

it('draws a row that opens a page as a link over each of its cells, its address written when the table is drawn, and a row that opens nothing as ever', function (): void {
    $ofTheRow = fn (string $address, int $place): string => "<a class=\"trama-ta-row-link\" href=\"{$address}\" aria-labelledby=\"trama-row-{$place}\"></a>";
    $forThePointer = fn (string $address): string => "<a class=\"trama-ta-row-link\" href=\"{$address}\" tabindex=\"-1\" aria-hidden=\"true\"></a>";

    expect(rowsDrawnAt('/looms'))->toBe(implode("\n", [
        // The link of the row is in its first cell, named by what that cell holds; the same link is over the other, for the pointer alone.
        '<tr class="fi-ta-row fi-clickable trama-ta-row-opens" wire:key="row-1">'
            .textCell('jacquard', ' id="trama-row-0"', $ofTheRow('/looms/north/jacquard', 0))
            .textCell('north', '', $forThePointer('/looms/north/jacquard')).'</tr>',
        // A value of an address is encoded as an address asks.
        '<tr class="fi-ta-row fi-clickable trama-ta-row-opens" wire:key="row-2">'
            .textCell('wide warp', ' id="trama-row-1"', $ofTheRow('/looms/north/wide%20warp', 1))
            .textCell('north', '', $forThePointer('/looms/north/wide%20warp')).'</tr>',
        // The step of this row does nothing: it is a row of a table that says nothing.
        '<tr class="fi-ta-row" wire:key="row-3">'.textCell('retired').textCell('south').'</tr>',
    ]));
});

it('draws the rows of a table that does not say where a click leads exactly as before', function (): void {
    expect(rowsDrawnAt('/looms/plain'))->toBe(implode("\n", [
        '<tr class="fi-ta-row" wire:key="row-1">'.textCell('jacquard').textCell('north').'</tr>',
        '<tr class="fi-ta-row" wire:key="row-2">'.textCell('wide warp').textCell('north').'</tr>',
        '<tr class="fi-ta-row" wire:key="row-3">'.textCell('retired').textCell('south').'</tr>',
    ]));
});

// The gallery

it('shows, in the story of the table, a table whose rows open a page of the panel the gallery is opened in', function (): void {
    $this->get('/looms/_trama/gallery/table')
        ->assertOk()
        ->assertSee('Rows that open a page')
        ->assertSee('<a class="trama-ta-row-link" href="/looms/_trama/gallery/cities/lisbon" aria-labelledby="trama-row-case-11-0"></a>', escape: false)
        // The code shown is where a click leads, as a table writes it.
        ->assertSee('<span class="trama-code-name">onRowClick</span>', escape: false)
        ->assertSee('<span class="trama-code-method">openInPage</span>', escape: false);

    expect(seen('/looms/_trama/gallery/cities/lisbon'))->toContain('<h1 class="fi-header-heading">Lisbon</h1>', 'In an address');

    expect(addressAStepLeadsTo(new NextStepFactory()->openInPage(GalleryCityPage::class, city: 'turin')))->toBe('/looms/_trama/gallery/cities/turin');
});
