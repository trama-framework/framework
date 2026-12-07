<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\RequestRecord;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\OpenPage;
use Trama\Tests\Fixtures\Pages\WrongPanel;
use Trama\Tests\Fixtures\Plugins\QuietSidebarPanel;
use Trama\Tests\Fixtures\Plugins\SidebarNotePlugin;
use Trama\Tests\Fixtures\Plugins\SidebarPanel;

/*
 * A plugin draws at the foot of the sidebar: once when a page opens, with
 * the record of that page, under the menu, in the order the panel names its
 * plugins. Never for the update of a block, and never on a screen that has
 * no sidebar.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');

    Route::middleware('web')->group(SidebarPanel::routes());
});

/** Somebody signed in to the panel, over an API that answers any list of customers at once. */
function signedInToTheSidebarPanel(): void
{
    Http::fake(['*/customers*' => Http::response([
        'items' => [[
            'id' => '1',
            'name' => 'Ada Lovelace',
            'email' => 'ada.lovelace@example.com',
            'blocked' => false,
            'billing_address' => ['zip_code' => '1000-100', 'street' => '10 Market Street', 'city' => 'Lisbon'],
            'group' => ['id' => '1', 'label' => 'Retail'],
            'created_at' => '2026-01-01T09:00:00Z',
            '_meta' => ['version' => '1', 'can' => ['update' => true]],
        ]],
        '_meta' => ['pagination' => ['total' => 1, 'page' => 1, 'page_size' => 25, 'total_pages' => 1], 'can' => ['create' => true]],
    ])]);

    session()->put(PanelSessions::key('sidebar'), app(PanelSessions::class)->sealed(
        new Session('a-token-of-the-test', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));
}

/** @return list<RequestRecord> the records handed at one place, from the last time this was asked */
function handedAt(string $place): array
{
    $records = config($place, []);

    config()->set($place, []);

    return $records;
}

it('asks a plugin once for the foot of the sidebar when a page opens, with the whole record of that page, the same the foot of the page gets', function (): void {
    signedInToTheSidebarPanel();

    $html = (string) $this->get('/sidebar/members?page=1')->assertOk()->getContent();

    $sidebar = handedAt('sidebar-footers');
    $page = handedAt('page-footers');

    expect($sidebar)->toHaveCount(1)
        ->and($page)->toHaveCount(1)
        // The very same record, read once.
        ->and($sidebar[0])->toBe($page[0])
        ->and($sidebar[0]->pageClass)->toBe(CustomerListPage::class)
        ->and($sidebar[0]->block)->toBeNull()
        ->and($sidebar[0]->query)->toBe('page=1')
        ->and($sidebar[0]->signedIn?->user->email)->toBe('ana@example.com')
        // The sidebar is written before the blocks in the page, and still has what they did.
        ->and(array_map(static fn ($call): array => [$call->source, $call->path, $call->status], $sidebar[0]->apiCalls))->toBe([[CustomerSource::class, '/customers', 200]])
        ->and($sidebar[0]->blocks)->toHaveCount(1)
        ->and($html)->toContain('First note, with 1 calls')
        ->and(strpos($html, 'trama-sidebar-footer'))->toBeLessThan(strpos($html, 'fi-ta-table'));
});

it('draws what each plugin shows under the menu, inside the sidebar, in the order the panel names them, and nothing for one that shows nothing', function (): void {
    $html = (string) $this->get('/sidebar/open')->assertOk()->getContent();

    expect(preg_match('#</nav>\s*<div class="trama-sidebar-footer"><div class="trama-sidebar-footer-item"><p class="acme-sidebar-note">First note, with 0 calls</p></div><div class="trama-sidebar-footer-item"><p class="acme-sidebar-note">Second note</p></div></div>\s*</div>#', $html))->toBe(1)
        ->and(substr_count($html, 'trama-sidebar-footer-item'))->toBe(2)
        // It is in the sidebar, before the place of the page.
        ->and(strpos($html, 'id="fi-main-sidebar"'))->toBeLessThan(strpos($html, 'class="trama-sidebar-footer"'))
        ->and(strpos($html, 'class="trama-sidebar-footer"'))->toBeLessThan(strpos($html, 'id="fi-main-content"'))
        // The foot of the page is as it was: a place for each plugin, and nothing of the sidebar in it.
        ->and($html)->toContain('<div data-trama-plugin-footer="0"></div>');
});

it('asks nothing for the foot of the sidebar on the update of a block', function (): void {
    signedInToTheSidebarPanel();

    preg_match('/wire:snapshot="([^"]+)"/', (string) $this->get('/sidebar/members')->assertOk()->getContent(), $found);

    handedAt('sidebar-footers');
    handedAt('page-footers');

    $response = $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => html_entity_decode($found[1], ENT_QUOTES), 'updates' => (object) [], 'calls' => [['method' => 'goToPage', 'params' => [2]]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    // The foot of the page was asked for the update. The foot of the sidebar was not.
    expect(handedAt('page-footers'))->toHaveCount(1)
        ->and(handedAt('sidebar-footers'))->toBe([])
        ->and($response->getContent())->not->toContain('acme-sidebar-note', 'trama-sidebar-footer');
});

it('leaves nothing at the foot of the sidebar when no plugin shows anything there, or the panel names none', function (): void {
    Route::middleware('web')->group(QuietSidebarPanel::routes());

    app()->bind(WrongPanel::class, fn (): WrongPanel => new WrongPanel(
        login: false,
        pages: fn (RouteFactory $route): array => [$route->page('/open', OpenPage::class)],
        menu: fn (MenuFactory $menu): array => [$menu->item('Open', OpenPage::class)],
    ));
    Route::middleware('web')->group(WrongPanel::routes());

    foreach (['/quiet-sidebar/open', '/wrong/open'] as $address) {
        expect((string) $this->get($address)->assertOk()->getContent())
            ->toContain('id="fi-main-sidebar"')
            ->not->toContain('trama-sidebar-footer');
    }
});

it('does not ask on a page of a panel that declares no menu, which has no sidebar', function (): void {
    app()->bind(WrongPanel::class, fn (): WrongPanel => new WrongPanel(
        login: false,
        pages: fn (RouteFactory $route): array => [$route->page('/open', OpenPage::class)],
        plugins: [SidebarNotePlugin::class],
    ));
    Route::middleware('web')->group(WrongPanel::routes());

    $html = (string) $this->get('/wrong/open')->assertOk()->getContent();

    expect(handedAt('sidebar-footers'))->toBe([])
        ->and(handedAt('page-footers'))->toHaveCount(1)
        ->and($html)->not->toContain('trama-sidebar-footer', 'id="fi-main-sidebar"', 'acme-sidebar-note');
});

it('does not ask on a screen that has no sidebar: the login and the gallery', function (): void {
    $this->get('/sidebar/login')->assertOk()->assertDontSee('trama-sidebar-footer')->assertDontSee('fi-main-sidebar');

    expect(handedAt('sidebar-footers'))->toBe([]);

    $html = (string) $this->get('/sidebar/_trama/gallery/text-field')->assertOk()->getContent();

    // The gallery has the foot of the page, and no sidebar.
    expect(handedAt('sidebar-footers'))->toBe([])
        ->and(handedAt('page-footers'))->toHaveCount(1)
        ->and($html)->not->toContain('trama-sidebar-footer', 'id="fi-main-sidebar"');
});

it('asks on the welcome page, which has a sidebar', function (): void {
    $html = (string) $this->get('/sidebar')->assertOk()->getContent();

    expect(handedAt('sidebar-footers'))->toHaveCount(1)
        ->and($html)->toContain('First note, with 0 calls', 'Second note');
});
