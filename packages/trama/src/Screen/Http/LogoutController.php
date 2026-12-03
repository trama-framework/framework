<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\Api\ApiException;
use Trama\Instantiator;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * Signs a person out of one panel.
 *
 * @internal
 */
final readonly class LogoutController
{
    public function __construct(
        private Instantiator $instantiator,
        private UrlGenerator $url,
        private PanelSessions $sessions,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        $panel = $this->instantiator->make($panelClass);
        $authenticator = $panel->authenticator();

        if ($authenticator === null) {
            throw new NotFoundHttpException;
        }

        $key = PanelRoutes::key($panel);
        $session = $this->sessions->of($request, $key);

        if ($session !== null) {
            try {
                $this->instantiator->make($authenticator)->logout($session);
            } catch (ApiException) {
                // The person leaves this panel whatever the API says. The token dies at its own end.
            }
        }

        // Only this panel is left: another panel of the same project keeps its own session.
        $this->sessions->forget($request, $key);
        $request->session()->forget("trama.intended.{$key}");
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return new RedirectResponse($this->url->route("trama.{$key}.login"));
    }
}
