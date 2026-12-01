<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Instantiator;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelShell;

/**
 * The gallery: every component of Trama in its states, in the look of the panel.
 * It exists to be looked at and compared while the framework is built.
 */
final readonly class GalleryController
{
    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private PanelShell $shell,
    ) {}

    public function __invoke(Request $request): View
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::gallery.index';

        return $this->view->make($view, [
            'data' => $this->shell->data($this->instantiator->make($panelClass), 'Component gallery'),
        ]);
    }
}
