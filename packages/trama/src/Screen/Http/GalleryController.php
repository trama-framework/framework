<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Instantiator;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Gallery\GalleryIndex;
use Trama\Screen\Gallery\GalleryLinkViewData;
use Trama\Screen\Gallery\GalleryPageData;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Plugin\PluginFooters;

/**
 * The gallery: every component of Trama working, in its states, in the look
 * of the panel. It exists only while the application is in debug mode.
 *
 * @internal
 */
final readonly class GalleryController
{
    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private UrlGenerator $url,
        private PanelShell $shell,
        private GalleryIndex $index,
        private PluginFooters $footers,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        // Every middleware of the panel let the request through.
        Progress::of($request)?->arrived();

        $panel = $this->instantiator->make($panelClass);
        $route = 'trama.'.PanelRoutes::key($panel).'.gallery';
        $slug = $request->route('story');

        if (! is_string($slug)) {
            $first = $this->index->first();

            if ($first === null) {
                throw new NotFoundHttpException;
            }

            return new RedirectResponse($this->url->route($route, ['story' => $this->index->slug($first)]));
        }

        $story = $this->index->find($slug);

        if ($story === null) {
            throw new NotFoundHttpException("The gallery has no story named [{$slug}].");
        }

        $sections = [];

        foreach ($this->index->sections() as $title => $stories) {
            foreach ($stories as $class) {
                $sections[$title][] = new GalleryLinkViewData(
                    title: $this->instantiator->make($class)->title(),
                    url: $this->url->route($route, ['story' => $this->index->slug($class)]),
                    current: $class === $story,
                );
            }
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::gallery.index';

        return $this->view->make($view, [
            'data' => new GalleryPageData(
                shell: $this->shell->data($panel, $this->instantiator->make($story)->title().' · Gallery', CurrentSession::from($request)),
                sections: $sections,
                story: $slug,
                footer: $this->footers->ofPage($request, $panel),
            ),
        ]);
    }
}
