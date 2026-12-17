<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Screen\Auth\RedirectAuthenticator;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugSwitch;
use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Http\FindsTheSession;
use Trama\Screen\Http\GalleryController;
use Trama\Screen\Http\LoginController;
use Trama\Screen\Http\LogoutController;
use Trama\Screen\Http\MiddlewareTrail;
use Trama\Screen\Http\PageController;
use Trama\Screen\Http\ThemeFontController;
use Trama\Screen\Http\ThemeLogoController;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Menu\MenuGroup;
use Trama\Screen\Page\Page;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Resource\PageRoute;
use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;

/**
 * Turns a panel into routes. Internal: a project hands Panel::routes() to the router.
 *
 * @internal
 */
final readonly class PanelRoutes
{
    /** The name, in the defaults of a route, of the page it opens. */
    public const string PAGE = 'pageClass';

    /** The name, in the defaults of a route, of the panel it belongs to. */
    public const string PANEL = 'panelClass';

    /** The name, in the action of a route, of the middleware the panel, the resource and the route declared for it. */
    public const string MIDDLEWARE = 'trama_middleware';

    /** The name, in the action of a route, of where each of those was declared: "panel", "resource" or "route". */
    public const string PLACES = 'trama_middleware_places';

    /** The name, among the attributes of a request that updates a block, of the panel the block is drawn for. */
    public const string DRAWN_FOR = 'trama.drawn-for';

    /** The addresses a panel uses for itself, under its own. */
    private const array TAKEN = ['login', 'login/redirect', 'login/callback', 'logout'];

    public function __construct(
        private Router $router,
        private Instantiator $instantiator,
        private Repository $config,
        private DebugSwitch $debug,
        private MiddlewareTrail $trail,
    ) {}

    /**
     * @param  class-string<Panel>  $panelClass
     */
    public function register(string $panelClass): void
    {
        $panel = $this->instantiator->make($panelClass);
        $key = self::key($panel);

        $this->refuseTakenAddress($panelClass, $panel, $key);

        $pages = $this->pages($panelClass, $panel);

        if (in_array(RequireSession::class, $panel->middleware(), true) && $panel->authenticator() === null) {
            throw new LogicException("The panel [{$panelClass}] asks for a session with RequireSession in middleware(), and has no login. Name the class that signs people in, in authenticator(), or take RequireSession away to leave the panel open.");
        }

        $this->refuseAMenuThatLeadsNowhere($panelClass, $panel, $pages);
        $this->refuseWhatIsNotAPlugin($panelClass, $panel);

        // Only a panel that names the debug plugin, in debug mode, has markers in the middleware of its routes.
        $watched = $this->debug->watches($panel);

        $this->router
            ->prefix(trim($panel->path(), '/'))
            ->group(function () use ($panelClass, $panel, $key, $pages, $watched): void {
                // A page is guarded by what the panel, its resource and its route
                // declared, and by what the application put around the panel: all of
                // it middleware of the route, run by the router. See guard().
                // The address of the panel is like any other: it answers only when a
                // page was registered there, and is a 404 otherwise. Its route always
                // exists, because the panel is named after it.
                $home = $this->router
                    ->get('/', PageController::class)
                    ->defaults(self::PANEL, $panelClass)
                    ->name(self::named($key, 'home'));

                if ($panel->authenticator() !== null) {
                    $this->router
                        ->get('login', [LoginController::class, 'show'])
                        ->defaults(self::PANEL, $panelClass)
                        ->name(self::named($key, 'login'));

                    // How the person signs in decides the routes: a form is sent,
                    // or the person leaves and comes back.
                    if (is_a($panel->authenticator(), RedirectAuthenticator::class, true)) {
                        $this->router
                            ->get('login/redirect', [LoginController::class, 'leave'])
                            ->defaults(self::PANEL, $panelClass)
                            ->name(self::named($key, 'login.leave'));

                        $this->router
                            ->get('login/callback', [LoginController::class, 'callback'])
                            ->defaults(self::PANEL, $panelClass)
                            ->name(self::named($key, 'login.callback'));
                    } else {
                        $this->router
                            ->post('login', [LoginController::class, 'send'])
                            ->defaults(self::PANEL, $panelClass)
                            ->name(self::named($key, 'login.send'));
                    }

                    $this->router
                        ->post('logout', LogoutController::class)
                        ->defaults(self::PANEL, $panelClass)
                        ->name(self::named($key, 'logout'));
                }

                // Every component in its states, for whoever builds a panel. Not for production.
                if ($this->config->get('app.debug') === true) {
                    // The page a row of a table of the gallery opens: a page as any other, with a value in its address.
                    $this->guard(
                        $this->router
                            ->get('_trama/gallery/cities/{city}', PageController::class)
                            ->defaults(self::PANEL, $panelClass)
                            ->defaults(self::PAGE, GalleryCityPage::class),
                        $panel->middleware(),
                        array_fill(0, count($panel->middleware()), 'panel'),
                        $watched,
                    );

                    // What the panel says of every page holds for the screens Trama puts in it.
                    $this->guard(
                        $this->router
                            ->get('_trama/gallery/{story?}', GalleryController::class)
                            ->where('story', '[a-z0-9-]+')
                            ->defaults(self::PANEL, $panelClass)
                            ->name(self::named($key, 'gallery')),
                        $panel->middleware(),
                        array_fill(0, count($panel->middleware()), 'panel'),
                        $watched,
                    );
                }

                $this->router
                    ->get('_trama/fonts/{index}', ThemeFontController::class)
                    ->whereNumber('index')
                    ->defaults('themeClass', $panel->theme())
                    ->name(self::named($key, 'font'));

                $this->router
                    ->get('_trama/logo/{version}', ThemeLogoController::class)
                    ->whereIn('version', ['light', 'dark'])
                    ->defaults('themeClass', $panel->theme())
                    ->name(self::named($key, 'logo'));

                // The pages come after the addresses of the panel itself: a route made of names between braces,
                // as "/{owner}/{name}", takes what no address written before it took, and never one of those.
                foreach ($pages as $path => $page) {
                    $route = $path === '' ? $home : $this->router->get((string) $path, PageController::class)->defaults(self::PANEL, $panelClass);

                    $this->guard($route->defaults(self::PAGE, $page['page']), $page['middleware'], $page['places'], $watched);
                }
            });
    }

    /**
     * Puts on a route what guards it: the step of Trama that finds who is
     * signed in, and then what the panel, the resource and the route declared,
     * as ordinary middleware of the route. What was declared is also written
     * on the route apart from what surrounds the panel: it is what guards each
     * update of the blocks of a page.
     *
     * On a watched route, each declared middleware has a marker in front of
     * it, which is how the debug plugin says which one answered. Anywhere
     * else the list is what was declared and nothing more.
     *
     * @param  list<string|Closure>  $declared
     * @param  list<string>  $places  where each one was declared
     */
    private function guard(Route $route, array $declared, array $places, bool $watched): void
    {
        // Written where Route::middleware() writes it: that method is described as taking
        // texts only, and the router takes a closure too.
        $route->action['middleware'] = [...(array) ($route->action['middleware'] ?? []), FindsTheSession::class, ...($watched ? $this->trail->marked($declared) : $declared)];
        $route->action[self::MIDDLEWARE] = $declared;
        $route->action[self::PLACES] = $places;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     */
    private function refuseWhatIsNotAPlugin(string $panelClass, Panel $panel): void
    {
        $named = [];

        foreach ($panel->plugins() as $pluginClass) {
            if (! is_subclass_of($pluginClass, Plugin::class)) {
                throw new LogicException("The panel [{$panelClass}] lists [{$pluginClass}] in plugins(), and it does not extend Plugin.");
            }

            foreach (new \ReflectionClass($pluginClass)->getConstructor()?->getParameters() ?? [] as $parameter) {
                if (str_contains((string) $parameter->getType(), Session::class)) {
                    throw new LogicException("The plugin [{$pluginClass}] of the panel [{$panelClass}] asks for a Session in its constructor. A plugin is built for the panel, not for one person: who is signed in is in signedIn of the RequestRecord a plugin receives in footer() and in sidebarFooter().");
                }
            }

            if (in_array($pluginClass, $named, true)) {
                throw new LogicException("The panel [{$panelClass}] lists the plugin [{$pluginClass}] twice in plugins(). Name each plugin once.");
            }

            $named[] = $pluginClass;
        }
    }

    /**
     * The pages of the panel, by their address under the one of the panel:
     * the ones of each resource, then the ones that belong to no resource.
     *
     * @param  class-string<Panel>  $panelClass
     * @return array<string, array{page: class-string<Page>, middleware: list<string|Closure>, places: list<string>}>
     */
    private function pages(string $panelClass, Panel $panel): array
    {
        $pages = [];

        foreach ($panel->resources() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class)) {
                throw new LogicException("The panel [{$panelClass}] lists [{$resourceClass}] in resources(), and it does not extend Resource.");
            }

            $resource = $this->instantiator->make($resourceClass);

            foreach ($resource->routes(new RouteFactory) as $route) {
                $pages = $this->with($pages, $route, $resourceClass, $panel, [...$panel->middleware(), ...$resource->middleware(), ...$route->middleware], [
                    ...array_fill(0, count($panel->middleware()), 'panel'),
                    ...array_fill(0, count($resource->middleware()), 'resource'),
                    ...array_fill(0, count($route->middleware), 'route'),
                ]);
            }
        }

        foreach ($panel->pages(new RouteFactory) as $route) {
            $pages = $this->with($pages, $route, $panelClass, $panel, [...$panel->middleware(), ...$route->middleware], [
                ...array_fill(0, count($panel->middleware()), 'panel'),
                ...array_fill(0, count($route->middleware), 'route'),
            ]);
        }

        return $pages;
    }

    /**
     * @param  array<string, array{page: class-string<Page>, middleware: list<string|Closure>, places: list<string>}>  $pages
     * @param  class-string  $declaredBy  the resource or the panel that wrote the route
     * @param  list<string|Closure>  $middleware  what guards the page: of the panel, of the resource, of the route, in that order
     * @param  list<string>  $places  where each of those was declared
     * @return array<string, array{page: class-string<Page>, middleware: list<string|Closure>, places: list<string>}>
     */
    private function with(array $pages, PageRoute $route, string $declaredBy, Panel $panel, array $middleware, array $places): array
    {
        $path = trim($route->path, '/');

        if (! is_subclass_of($route->pageClass, Page::class)) {
            throw new LogicException("The route [{$route->path}] of [{$declaredBy}] opens [{$route->pageClass}], and it does not extend Page.");
        }

        if (isset($pages[$path])) {
            throw new LogicException("The pages [{$pages[$path]['page']}] and [{$route->pageClass}] have the same address [{$route->path}]. Every page needs its own.");
        }

        // A step that opens a page finds its address by the class of the page: two routes would leave it with no way to say which.
        foreach ($pages as $other => $page) {
            if ($page['page'] === $route->pageClass) {
                throw new LogicException("The page [{$route->pageClass}] is registered in two routes of the panel [".$panel::class."]: [/{$other}] and [/{$path}]. A page is registered in one route: whatever opens it finds its address by its class. Write a page class for each address.");
            }
        }

        // These are addresses of the panel itself. A page there would take their place without a word.
        if (in_array($path, self::TAKEN, true) || str_starts_with($path, '_trama')) {
            throw new LogicException("The route [{$route->path}] of [{$declaredBy}] is an address the panel uses itself. Give the page another one.");
        }

        // RequireSession sends people to a login, and only an authenticator makes one.
        if (in_array(RequireSession::class, $middleware, true) && $panel->authenticator() === null) {
            throw new LogicException("The route [{$route->path}] of [{$declaredBy}] asks for a session with RequireSession, and the panel [".$panel::class.'] has no login. Name the class that signs people in, in authenticator() of the panel, or take RequireSession away to leave the page open.');
        }

        return [...$pages, $path => ['page' => $route->pageClass, 'middleware' => $middleware, 'places' => $places]];
    }

    /**
     * An item of the menu leads to a page the panel registered.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  array<string, array{page: class-string<Page>, middleware: list<string|Closure>, places: list<string>}>  $pages
     */
    private function refuseAMenuThatLeadsNowhere(string $panelClass, Panel $panel, array $pages): void
    {
        $paths = array_flip(array_map(static fn (array $page): string => $page['page'], $pages));

        foreach ($panel->menu(new MenuFactory) as $entry) {
            foreach ($entry instanceof MenuGroup ? $entry->items : [$entry] as $item) {
                if (! isset($paths[$item->pageClass])) {
                    throw new LogicException("The item [{$item->label}] of the menu of [{$panelClass}] leads to [{$item->pageClass}], which the panel did not register. Add its route to a resource, or to pages() of the panel.");
                }

                // An item of the menu writes no value of an address: it leads to a page whose address is whole as it is.
                if (str_contains((string) $paths[$item->pageClass], '{')) {
                    throw new LogicException("The item [{$item->label}] of the menu of [{$panelClass}] leads to [{$item->pageClass}], whose route [/{$paths[$item->pageClass]}] has a name between braces. The menu has no value to give it: lead the item to a page whose route has none.");
                }
            }
        }
    }

    /**
     * Two panels at one address would overwrite each other without a word.
     *
     * @param  class-string<Panel>  $panelClass
     */
    private function refuseTakenAddress(string $panelClass, Panel $panel, string $key): void
    {
        // The router indexes names late, so the routes are read one by one.
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== self::named($key, 'home')) {
                continue;
            }

            $other = $route->defaults[self::PANEL] ?? null;

            throw new LogicException(sprintf(
                'The panels [%s] and [%s] have the same address [%s]. Every panel needs its own path().',
                is_string($other) ? $other : 'unknown',
                $panelClass,
                $panel->path(),
            ));
        }
    }

    /**
     * The name of a panel in route names and CSS classes, taken from its address.
     */
    /**
     * The panel a request is for, as its route says, or null for a route
     * that is not of a panel.
     *
     * @return ?class-string<Panel>
     */
    public static function panelClassOf(Request $request): ?string
    {
        $panelClass = $request->route(self::PANEL);

        return is_string($panelClass) && is_subclass_of($panelClass, Panel::class) ? $panelClass : null;
    }

    /**
     * The panel what a request draws is for: the one its route says, or, for
     * the update of a block, which goes to the address of Livewire, the one
     * the block noted under DRAWN_FOR. Null where nothing of a panel is drawn.
     *
     * @return ?class-string<Panel>
     */
    public static function panelClassDrawnFor(Request $request): ?string
    {
        $noted = $request->attributes->get(self::DRAWN_FOR);

        return self::panelClassOf($request) ?? (is_string($noted) && is_subclass_of($noted, Panel::class) ? $noted : null);
    }

    /**
     * The panel a request for a screen of Trama is for: a route that is not
     * of a panel is not found.
     *
     * @return class-string<Panel>
     */
    public static function panelClassOrNotFound(Request $request): string
    {
        return self::panelClassOf($request) ?? throw new NotFoundHttpException;
    }

    /** The name of a route of a panel: "trama.shop.login" for the route "login" of the panel at /shop. */
    public static function name(Panel $panel, string $route): string
    {
        return self::named(self::key($panel), $route);
    }

    /** The name of a route of the panel with this key. */
    public static function named(string $key, string $route): string
    {
        return "trama.{$key}.{$route}";
    }

    public static function key(Panel $panel): string
    {
        $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($panel->path())), '-');

        return $key === '' ? 'root' : $key;
    }
}
