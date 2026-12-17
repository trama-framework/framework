<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\DataContext;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Block\ActionsBlock;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Menu\PanelMenu;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageBlocks;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PageViewData;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Page\WelcomePageData;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Plugin\PluginFooters;

/**
 * Opens a page of a panel: its title and its blocks, inside the shell. The
 * page is a frame. Each block is a component of its own, which reads its own
 * records, guarded by the middleware of this page.
 *
 * @internal
 */
final readonly class PageController
{
    private const string DOCUMENTATION = 'https://trama-framework.github.io/docs/';

    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private PanelShell $shell,
        private PanelMenu $menu,
        private Router $router,
        private UrlGenerator $url,
        private Application $application,
        private PluginFooters $footers,
        private PageLayout $layout,
        private PageBlocks $blocks,
    ) {}

    public function __invoke(Request $request): View
    {
        $panelClass = PanelRoutes::panelClassOrNotFound($request);
        $pageClass = $request->route(PanelRoutes::PAGE);

        if (! is_string($pageClass) || ! is_subclass_of($pageClass, Page::class)) {
            throw new NotFoundHttpException;
        }

        // Every middleware of the page let the request through.
        Progress::of($request)?->arrived();

        // Who is signed in to the panel, found before the middleware of the page ran. Nobody, on an open page, is not a fault.
        $session = CurrentSession::from($request);

        $panel = $this->instantiator->make($panelClass);
        $page = $this->instantiator->make($pageClass);
        // The values of the address: a page builds its references and its title with them, and reads nothing to do so.
        $context = new DataContext($session, routeValues: self::routeValues($request));
        $title = $page->title($context);

        // The welcome page has no blocks: its content is drawn here, by a view of its own.
        if ($page instanceof WelcomePage) {
            return $this->welcome($request, $panel, $title, $session);
        }

        $placed = $page->blocks(new BlockFactory, $context);

        // Every block that draws something, depth first: an organiser around it changes neither its place nor its names.
        // A layout that makes no sense is refused here, before any block is drawn.
        $leaves = $this->layout->leaves($placed, $pageClass);

        // What loads apart runs in a request of its own: the record of the page says so, for the debug panel.
        Recording::of($request)?->blocksLoadApart(count(array_filter($leaves, PageBlocks::loadsApart(...))));

        $route = $request->route();
        $blocks = $this->blocks->of($placed, $leaves, $panelClass, $pageClass, self::routeValues($request), $route instanceof Route ? $route->uri() : '', $request->query->all());

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::page.index';

        return $this->view->make($view, [
            'data' => new PageViewData(
                shell: $this->shell->data($panel, $title, $session),
                menu: $this->menu->data($panel, $pageClass),
                title: $title,
                blocks: $blocks,
                footer: $this->footers->ofPage($request, $panel),
                sidebarFooter: $this->footers->ofSidebar($request, $panel),
                // A page opened over this one stands in a place of its own, on a page that has something to open it.
                panelClass: self::opensAPageOver($leaves) ? $panelClass : '',
            ),
        ]);
    }

    /**
     * Whether a block of the page may open a page over it: a table, by a
     * click on a row or an action, a form, by its submit, a block of
     * actions. A page of displays and pieces opens nothing, and draws no
     * place for it.
     *
     * @param  list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>  $leaves
     */
    private static function opensAPageOver(array $leaves): bool
    {
        return array_any($leaves, static fn (object $block): bool => ! $block instanceof DisplayBlock);
    }

    private function welcome(Request $request, Panel $panel, string $title, ?Session $session): View
    {
        $gallery = PanelRoutes::name($panel, 'gallery');

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::page.welcome';

        return $this->view->make($view, [
            'data' => new WelcomePageData(
                shell: $this->shell->data($panel, $title, $session),
                menu: $this->menu->data($panel, WelcomePage::class),
                hasLogin: $panel->authenticator() !== null,
                documentationUrl: self::DOCUMENTATION.($this->application->getLocale() === 'pt_BR' ? 'pt-br/' : ''),
                // The gallery has an address only in debug mode, when its route was registered.
                galleryUrl: $this->router->has($gallery) ? $this->url->route($gallery) : null,
                footer: $this->footers->ofPage($request, $panel),
                sidebarFooter: $this->footers->ofSidebar($request, $panel),
            ),
        ]);
    }

    /**
     * The values of the address of the page, by the names its route gives
     * them between braces.
     *
     * @return array<string, string>
     */
    private static function routeValues(Request $request): array
    {
        $route = $request->route();
        $values = [];

        if (! $route instanceof Route) {
            return $values;
        }

        foreach ($route->parameterNames() as $name) {
            $value = is_string($name) ? $route->parameter($name) : null;

            if (is_string($name) && is_scalar($value)) {
                $values[$name] = (string) $value;
            }
        }

        return $values;
    }
}
