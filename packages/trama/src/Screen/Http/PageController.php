<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\HtmlString;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\DataContext;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\DisplayBlockComponent;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Menu\PanelMenu;
use Trama\Screen\Page\BlockViewData;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PageViewData;
use Trama\Screen\Page\PieceRenderer;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Page\WelcomePageData;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Piece\ContainerPiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Plugin\PluginFooters;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableConfigs;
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
        private TableConfigs $configs,
        private PageLayout $layout,
        private PieceRenderer $pieces,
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

        // Each table keeps its page and its sort in the address under names of its own: plain for the first, after its name for the others.
        $tables = array_values(array_filter($leaves, static fn (Block $block): bool => $block instanceof TableBlock));
        $prefixes = $this->address->prefixes($pageClass, array_map(static fn (TableBlock $block): string => $block->tableClass, $tables));

        // What loads apart runs in a request of its own: the record of the page says so, for the debug panel.
        Recording::of($request)?->blocksLoadApart(count(array_filter($leaves, static fn (TableBlock|DisplayBlock $block): bool => ! $block->comesWithPage)));

        $drawn = [];

        foreach ($leaves as $position => $block) {
            $drawn[] = $this->blockViewData($request, $panelClass, $pageClass, $block, $position, $block instanceof TableBlock ? array_shift($prefixes) ?? '' : '');
        }

        $blocks = $this->placed($placed, $drawn);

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

    /**
     * The blocks as the view places them: each organiser with what it holds,
     * and each block that draws something taken, in order, from those drawn.
     *
     * @param  array<array-key, mixed>  $placed  checked already, by the layout of the page
     * @param  list<BlockViewData>  $drawn  one a block that draws something, depth first; taken as they are placed
     * @return list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>
     */
    private function placed(array $placed, array &$drawn): array
    {
        $blocks = [];

        foreach ($placed as $block) {
            $blocks[] = match (true) {
                $block instanceof GridBlock => $this->layout->drawnGrid($block, $this->placed($block->items, $drawn)),
                $block instanceof ContainerPiece && $block->labelPart() !== null => new HtmlString($block->draw()),
                $block instanceof ContainerPiece => new ContainerViewData($block->classes(), $this->placed($block->items, $drawn)),
                $block instanceof SectionBlock => $block->viewData($this->placed($block->items, $drawn)),
                $block instanceof Piece, $block instanceof PieceBlock => $this->pieces->render($block),
                default => array_shift($drawn) ?? throw new LogicException('A page placed more blocks than it drew.'),
            };
        }

        return $blocks;
    }

    /**
     * What draws one block of the page: its component, and what it starts
     * with. A block that loads when it is seen, which is every block that
     * does not come with its page, also starts with the route its page is
     * drawn on and, a table, with the query of its address: it is mounted in
     * a request of its own, where neither is there, and Livewire keeps them
     * signed in its skeleton.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     */
    private function blockViewData(Request $request, string $panelClass, string $pageClass, TableBlock|DisplayBlock $block, int $position, string $addressPrefix): BlockViewData
    {
        $route = $request->route();
        $routeValues = self::routeValues($request);
        $reference = $block instanceof DisplayBlock ? $block->reference : $block->parent;
        $drawnOn = $route instanceof Route ? $route->uri() : '';

        // A block loads when it is seen, unless it comes with its page. A block of a shared reference is mounted with
        // the page, as its skeleton, and waits for the first block of its reference to be seen: then all of them
        // load together, in one request, and the record is read once.
        $apart = match (true) {
            $block->comesWithPage => [],
            $reference !== null && $reference->shared => ['reference' => $reference->key(), 'waiting' => true, 'pageRoute' => $drawnOn],
            default => ['lazy' => true, 'pageRoute' => $drawnOn],
        };
        $apart = [...$apart, ...($routeValues === [] ? [] : ['routeValues' => $routeValues])];

        if ($block instanceof DisplayBlock) {
            // Refused here, before any block is drawn: a page has no record of its own to show yet.
            if ($block->sourceClass === null) {
                throw DisplayBlockComponent::hasNoRecord($pageClass);
            }

            if (! $block->comesWithPage) {
                DisplayBlockComponent::checkItTakesNoRecord($block, $pageClass);
            }

            return new BlockViewData(
                component: DisplayBlockComponent::NAME,
                parameters: ['panelClass' => $panelClass, 'pageClass' => $pageClass, 'position' => $position, ...$apart],
                key: "block-{$position}",
            );
        }

        // A table whose filters are not a text or a select, or whose choices make no sense, is refused here,
        // before any block is drawn. Nothing is asked of an API for it.
        $table = $this->instantiator->make($block->tableClass);
        $this->configs->of($table);
        $this->filters->of($table);

        return new BlockViewData(
            component: TableBlockComponent::NAME,
            parameters: [
                'panelClass' => $panelClass,
                'pageClass' => $pageClass,
                'tableClass' => $block->tableClass,
                'addressPrefix' => $addressPrefix,
                ...($block->title === null ? [] : ['title' => $block->title->viewData()->toArray()]),
                // Where what it holds stands in its frame, when the block says other than the top.
                ...(StyleClasses::verticalAlignment($block->verticalAlignment) === '' ? [] : ['verticalAlignment' => StyleClasses::verticalAlignment($block->verticalAlignment)]),
                ...($block->parent === null ? [] : ['parentSource' => $block->parent->sourceClass, 'parentId' => $block->parent->id]),
                ...($block->comesWithPage ? $apart : [...$apart, 'query' => $request->query->all()]),
            ],
            key: "block-{$position}",
        );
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
