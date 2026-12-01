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
 * The address of the panel itself. Until pages exist, it shows the empty shell.
 */
final readonly class PanelHomeController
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

        $panel = $this->instantiator->make($panelClass);

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::panel.empty';

        return $this->view->make($view, [
            'data' => $this->shell->data($panel, $panel->name()),
        ]);
    }
}
