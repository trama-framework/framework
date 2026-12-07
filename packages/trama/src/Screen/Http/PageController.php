<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\DataContext;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Menu\PanelMenu;
use Trama\Screen\Page\BlockViewData;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageViewData;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Page\WelcomePageData;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Plugin\PluginFooters;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableFilters;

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
        private TableAddress $address,
        private TableFilters $filters,
    ) {}

    public function __invoke(Request $request): View
    {
        $panelClass = $request->route('panelClass');
        $pageClass = $request->route(PanelRoutes::PAGE);

        if (! is_string($panelClass) || ! is_subclass_of($panelClass, Panel::class) || ! is_string($pageClass) || ! is_subclass_of($pageClass, Page::class)) {
            throw new NotFoundHttpException;
        }

        // Every middleware of the page let the request through.
        Progress::of($request)?->arrived();

        // Who is signed in to the panel, found before the middleware of the page ran. Nobody, on an open page, is not a fault.
        $session = CurrentSession::from($request);

        $panel = $this->instantiator->make($panelClass);
        $page = $this->instantiator->make($pageClass);
        $context = new DataContext($session);
        $title = $page->title($context);

        // The welcome page has no blocks: its content is drawn here, by a view of its own.
        if ($page instanceof WelcomePage) {
            return $this->welcome($request, $panel, $title, $session);
        }

        $placed = $page->blocks(new BlockFactory, $context);
        $blocks = [];

        // Each table keeps its page and its sort in the address under names of its own: plain for the first, after its name for the others.
        $prefixes = $this->address->prefixes($pageClass, array_map(static fn (TableBlock $block): string => $block->tableClass, $placed));

        foreach ($placed as $position => $block) {
            // A table whose filters are not a text or a select is refused here, before any block is drawn.
            $this->filters->of($this->instantiator->make($block->tableClass));

            $blocks[] = new BlockViewData(
                component: TableBlockComponent::NAME,
                parameters: ['panelClass' => $panelClass, 'pageClass' => $pageClass, 'tableClass' => $block->tableClass, 'addressPrefix' => $prefixes[$position]],
                key: "block-{$position}",
            );
        }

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
            ),
        ]);
    }

    private function welcome(Request $request, Panel $panel, string $title, ?Session $session): View
    {
        $gallery = 'trama.'.PanelRoutes::key($panel).'.gallery';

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
}
