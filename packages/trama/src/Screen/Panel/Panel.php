<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Closure;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Menu\MenuGroup;
use Trama\Screen\Menu\MenuItem;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Resource\PageRoute;
use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;
use Trama\Screen\Theme\TramaTheme;

/**
 * The application shell: its base address, its theme and what it contains.
 */
abstract class Panel
{
    /**
     * The base address of the panel, like "/admin".
     */
    abstract public function path(): string;

    /**
     * The name shown in the shell and in the title of the browser tab.
     */
    public function name(): string
    {
        return 'Trama';
    }

    /**
     * The class that gives the panel its look. The default is the theme of Trama.
     *
     * @return class-string<TramaTheme>
     */
    public function theme(): string
    {
        return TramaTheme::class;
    }

    /**
     * The class that signs people in. It says how a person signs in, not
     * which pages ask for it: that is said with RequireSession, in
     * middleware(). The default is no login at all.
     *
     * @return ?class-string<Authenticator>
     */
    public function authenticator(): ?string
    {
        return null;
    }

    /**
     * Middleware for every page of the panel. RequireSession here puts the
     * whole panel behind its login. The default is none: a page nobody
     * guards is open. A resource and a route add their own, and nothing
     * takes one away.
     *
     * @return list<string|Closure> as Laravel takes it: a class, an alias, a group, "name:parameters" or a closure
     */
    public function middleware(): array
    {
        return [];
    }

    /**
     * The resources of the panel, each one named here. Nothing is found by
     * looking through folders.
     *
     * @return list<class-string<\Trama\Screen\Resource\Resource>>
     */
    public function resources(): array
    {
        return [];
    }

    /**
     * The pages that belong to no resource, such as a dashboard or a report.
     * A route may have names between braces, as "/repositories/{owner}/{name}":
     * the page reads each with $context->route(). A page is registered in
     * one route of the panel.
     *
     * @return list<PageRoute>
     */
    public function pages(RouteFactory $route): array
    {
        return [];
    }

    /**
     * The whole menu of the panel, in the order it is drawn. An item leads to
     * a page, whether a resource or pages() registered it.
     *
     * @return list<MenuItem|MenuGroup>
     */
    public function menu(MenuFactory $menu): array
    {
        return [];
    }

    /**
     * The plugins of the panel, each one named here: parts of a panel
     * delivered by a package. They draw in the order they are written. The
     * default is none.
     *
     * @return list<class-string<Plugin>>
     */
    public function plugins(): array
    {
        return [];
    }

    /**
     * The routes of the panel, to be handed to the router of the application:
     *
     *     Route::group([], AdminPanel::routes());
     *
     * @return Closure(): void
     */
    final public static function routes(): Closure
    {
        return static function (): void {
            app()->make(PanelRoutes::class)->register(static::class);
        };
    }
}
