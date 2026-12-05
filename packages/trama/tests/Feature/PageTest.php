<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\DeskPanel;
use Trama\Tests\Fixtures\Pages\GroupListPage;
use Trama\Tests\Fixtures\Pages\OfficePanel;
use Trama\Tests\Fixtures\Pages\RecordResource;
use Trama\Tests\Fixtures\Pages\ShopPanel;
use Trama\Tests\Fixtures\Pages\WrongPanel;

/*
 * A panel declares its resources, its pages and its menu, and a page opens at
 * its address, against the demo API that runs next to the tests.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ShopPanel::routes());
    Route::middleware('web')->group(OfficePanel::routes());
});

function signInTo(string $panel, string $email = 'ana@example.com'): void
{
    test()->post("/{$panel}/login", ['email' => $email, 'password' => 'trama-demo'])->assertRedirect("/{$panel}");
}

function refusal(WrongPanel $panel): string
{
    app()->bind(WrongPanel::class, fn (): WrongPanel => $panel);

    try {
        Route::middleware('web')->group(WrongPanel::routes());
    } catch (LogicException $refused) {
        return $refused->getMessage();
    }

    return 'It was not refused.';
}

it('opens a page of a resource at its address, with the title the page gives', function (): void {
    signInTo('shop');

    $this->get('/shop/customers')
        ->assertOk()
        ->assertSee('<title>Customers of Ana Souza - Trama</title>', escape: false)
        ->assertSee('<h1 class="fi-header-heading">Customers of Ana Souza</h1>', escape: false);
});

it('draws a table block with the first page of what its source lists', function (): void {
    signInTo('shop');

    $this->get('/shop/customers')
        ->assertSee('wire:name="trama-table-block"', escape: false)
        ->assertSeeInOrder(['Name', 'City', 'Group'])
        ->assertSeeInOrder(['Ada Lovelace', 'Lisbon', 'Retail'])
        // The column the table marks as sortable has its control, and the others have none.
        ->assertSee('wire:click="sortBy(&quot;name&quot;)"', escape: false)
        ->assertDontSee('sortBy(&quot;billingAddress.city&quot;)', escape: false)
        ->assertSee('Showing 1 to 25 of 64 results');
});

it('opens a page that belongs to no resource', function (): void {
    signInTo('shop');

    $this->get('/shop/reports/groups')
        ->assertOk()
        ->assertSee('<h1 class="fi-header-heading">Groups</h1>', escape: false)
        ->assertSee('Retail');
});

it('opens the page registered at the address of the panel itself', function (): void {
    signInTo('office');

    $this->get('/office')
        ->assertOk()
        ->assertSee('<h1 class="fi-header-heading">Groups</h1>', escape: false)
        ->assertSee('Retail');
});

it('gives each block of a page a component of its own', function (): void {
    signInTo('office');

    expect(substr_count((string) $this->get('/office')->getContent(), 'wire:name="trama-table-block"'))->toBe(2);
});

it('sends whoever is not signed in to the login, and back to the page afterwards', function (): void {
    $this->get('/shop/customers')->assertRedirect('/shop/login?redirectTo=%2Fshop%2Fcustomers');

    $this->post('/shop/login?redirectTo=%2Fshop%2Fcustomers', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect('/shop/customers');
});

it('draws the menu in the sidebar, in the order it was written, and marks the page being shown', function (): void {
    signInTo('shop');

    $html = (string) $this->get('/shop/customers')->assertSee('fi-body-has-navigation')->getContent();

    expect($html)
        ->toMatch('~<li class="fi-sidebar-item fi-sidebar-item-has-url fi-active">\s*<a href="http://localhost/shop/customers"\s+aria-current="page"~')
        ->toMatch('~<li class="fi-sidebar-item fi-sidebar-item-has-url">\s*<a href="http://localhost/shop/reports/groups"~')
        ->toContain('data-group-label="Reports"')
        ->and(strpos($html, 'http://localhost/shop/customers'))->toBeLessThan(strpos($html, 'data-group-label="Reports"'));
});

it('draws the icon of an item, of Trama or of the project', function (): void {
    signInTo('shop');

    $this->get('/shop/customers')
        ->assertSee('<svg class="fi-icon fi-size-lg" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-slot="icon">', escape: false)
        ->assertSee('data-acme="loom"', escape: false);
});

it('answers 404 at an address of the panel that nothing was declared for, its own included, in debug mode and outside it', function (bool $debug): void {
    Route::middleware('web')->group(DeskPanel::routes());

    $this->post('/desk/login', ['email' => 'ana@example.com', 'password' => 'trama-demo']);

    config()->set('app.debug', $debug);

    $this->get('/desk')->assertNotFound()->assertDontSee('fi-panel-desk')->assertDontSee('DeskPanel');
    $this->get('/desk/nowhere')->assertNotFound();
    $this->get('/desk/customers/nowhere')->assertNotFound();
})->with([true, false]);

it('sends each person, after signing in, where the authenticator says for the session it receives', function (string $email, string $address): void {
    Route::middleware('web')->group(DeskPanel::routes());

    $this->post('/desk/login', ['email' => $email, 'password' => 'trama-demo'])->assertRedirect($address);

    $this->get($address)->assertOk();

    // Whoever is already signed in and opens the login goes to the same place,
    // or to the address of the panel that came with it.
    $this->get('/desk/login')->assertRedirect($address);
    $this->get('/desk/login?redirectTo=/desk/customers%3Fpage%3D2')->assertRedirect('/desk/customers?page=2');
    $this->get('/desk/login?redirectTo=//elsewhere.example.com')->assertRedirect($address);
})->with([
    'who may do everything' => ['ana@example.com', '/desk/customers'],
    'who may only read' => ['rui@example.com', '/desk/reports/groups?from=login&status=active'],
]);

it('sends the person to the address of the panel when the authenticator says nothing', function (): void {
    $this->post('/office/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect('http://localhost/office');
});

it('keeps the gallery out of the menu, in debug mode too', function (): void {
    signInTo('shop');
    signInTo('office');

    // The menu is what the panel declared, and nothing more.
    $this->get('/shop/customers')->assertSee('data-group-label="Reports"', escape: false)->assertDontSee('_trama/gallery');

    // A panel with pages and no menu has no sidebar.
    $this->get('/office')->assertDontSee('fi-main-sidebar')->assertDontSee('_trama/gallery');

    // The gallery is still at its address: the debug panel leads to it.
    $this->get('/shop/_trama/gallery/text-field')->assertOk();
});

it('refuses a page of the panel that asks for a record', function (string $path): void {
    expect(refusal(new WrongPanel(pages: fn (RouteFactory $route): array => [$route->page($path, GroupListPage::class)])))
        ->toContain("The route [{$path}] in pages()", 'Only a resource loads a record');
})->with(['/groups/{id}', '/groups/{parentId}/members']);

it('refuses a marker that is not one of the two', function (): void {
    expect(refusal(new WrongPanel(pages: fn (RouteFactory $route): array => [$route->page('/groups/{group}', GroupListPage::class)])))
        ->toContain('The only markers of a route are {id} and {parentId}');
});

it('refuses, for now, a page of a resource that asks for a record', function (): void {
    expect(refusal(new WrongPanel(resources: [RecordResource::class])))
        ->toContain('[/customers/{id}]', 'cannot be opened yet');
});

it('refuses a menu item that leads to a page the panel did not register', function (): void {
    expect(refusal(new WrongPanel(
        pages: fn (RouteFactory $route): array => [$route->page('/groups', GroupListPage::class)],
        menu: fn (MenuFactory $menu): array => [$menu->group('People', [$menu->item('Customers', CustomerListPage::class)])],
    )))->toContain('The item [Customers]', CustomerListPage::class, 'did not register');
});

it('refuses two pages at one address', function (): void {
    expect(refusal(new WrongPanel(pages: fn (RouteFactory $route): array => [
        $route->page('/groups', GroupListPage::class),
        $route->page('groups/', CustomerListPage::class),
    ])))->toContain(GroupListPage::class, CustomerListPage::class, 'have the same address');
});

it('refuses a page at an address the panel uses itself', function (string $path): void {
    expect(refusal(new WrongPanel(pages: fn (RouteFactory $route): array => [$route->page($path, GroupListPage::class)])))
        ->toContain('is an address the panel uses itself');
})->with(['/login', '/logout', '/_trama/gallery']);

it('refuses what is not a page, and what is not a resource', function (): void {
    expect(refusal(new WrongPanel(pages: fn (RouteFactory $route): array => [$route->page('/groups', ShopPanel::class)])))
        ->toContain('does not extend Page')
        ->and(refusal(new WrongPanel(resources: [GroupListPage::class])))
        ->toContain('does not extend Resource');
});
