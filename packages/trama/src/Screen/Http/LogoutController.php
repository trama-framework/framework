<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\Api\ApiException;
use Trama\Instantiator;
use Trama\Record\Recordings;
use Trama\Screen\Auth\Authenticators;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Plugin\LedHere;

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
        private Authenticators $authenticators,
        private Recordings $recordings,
        private LedHere $ledHere,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        $panel = $this->instantiator->make($panelClass);

        // The way out is in the record of this request, with its trace id, and in the log.
        $authenticator = $this->authenticators->of($panel, $this->recordings->of($request, $panelClass))
            ?? throw new NotFoundHttpException;

        $key = PanelRoutes::key($panel);
        $session = $this->sessions->of($request, $key);

        if ($session !== null) {
            try {
                $authenticator->logout($session);
            } catch (ApiException) {
                // The person leaves this panel whatever the API says. The token dies at its own end.
            }
        }

        // Only this panel is left: another panel of the same project keeps its own session.
        $this->sessions->forget($request, $key);

        // Nothing waits for the next page: it may be of another person in the same browser.
        $this->ledHere->forget($request, $panel);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return new RedirectResponse($this->url->route("trama.{$key}.login"));
    }
}
