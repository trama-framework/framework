<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Trama\Screen\Page\Page;

/**
 * The pages a panel registered and the address of each, read from the routes
 * of the application.
 *
 * @internal
 */
final readonly class PanelPages
{
    public function __construct(
        private Router $router,
        private UrlGenerator $url,
    ) {}

    /**
     * @param  class-string<Panel>  $panelClass
     * @return array<class-string<Page>, string> the address of each page whose address has no value to be written, by its class
     */
    public function urls(string $panelClass): array
    {
        $urls = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $pageClass = $route->defaults[PanelRoutes::PAGE] ?? null;

            if (($route->defaults[PanelRoutes::PANEL] ?? null) !== $panelClass || ! is_string($pageClass) || ! is_subclass_of($pageClass, Page::class)) {
                continue;
            }

            // A page whose route has a name between braces has no address until its values are written: see PageAddresses.
            if ($route->parameterNames() !== []) {
                continue;
            }

            $urls[$pageClass] = $this->url->toRoute($route, [], true);
        }

        return $urls;
    }

    /**
     * The route a panel registered for a page, or null when it registered
     * none. A page is registered in one route of a panel.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     */
    public function route(string $panelClass, string $pageClass): ?Route
    {
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if (($route->defaults[PanelRoutes::PANEL] ?? null) === $panelClass && ($route->defaults[PanelRoutes::PAGE] ?? null) === $pageClass) {
                return $route;
            }
        }

        return null;
    }

    /**
     * The route a panel registered for a page at one address, as the router
     * writes it ("shop/customers"), or null when the panel registered no such
     * route for that page.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     */
    public function routeAt(string $panelClass, string $pageClass, string $uri): ?Route
    {
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if ($route->uri() === $uri && ($route->defaults[PanelRoutes::PANEL] ?? null) === $panelClass && ($route->defaults[PanelRoutes::PAGE] ?? null) === $pageClass) {
                return $route;
            }
        }

        return null;
    }
}
