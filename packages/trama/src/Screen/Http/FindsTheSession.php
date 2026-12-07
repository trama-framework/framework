<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Record\Recordings;
use Trama\Record\SentElsewhere;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Auth\SessionGuard;
use Trama\Screen\Debug\DebugSwitch;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Plugin\LedHere;

/**
 * The one step Trama puts in front of the middleware of a page. It guards
 * nothing: it finds who is signed in to the panel and leaves it with the
 * request, where CurrentSession reads it. So every middleware declared for
 * the page sees the same, wherever it is written in the list.
 *
 * It is also where the record of the request starts, when the request is the
 * opening of a page. For the update of a block the record is the one of that
 * block, started by the block.
 *
 * @internal
 */
final readonly class FindsTheSession
{
    public function __construct(
        private Instantiator $instantiator,
        private SessionGuard $sessions,
        private Recordings $recordings,
        private DebugSwitch $debug,
        private MiddlewareTrail $trail,
        private LedHere $ledHere,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_subclass_of($panelClass, Panel::class)) {
            return $next($request);
        }

        $panel = $this->instantiator->make($panelClass);

        // A block that is updated brought its own record and its own progress. A page that opens starts them here,
        // before the session is found: an exchange of the token is part of the request.
        $recording = Recording::of($request);
        $opensAPage = $recording === null;

        if ($recording === null) {
            $pageClass = $request->route(PanelRoutes::PAGE);
            // Only a page keeps its query and its headers. Another screen of Trama, such as the gallery, keeps its path.
            $recording = is_string($pageClass)
                ? $this->recordings->startForAPage($request, $panelClass, $pageClass)
                : $this->recordings->start($request, $panelClass, null, null);

            $request->attributes->set(Recording::ATTRIBUTE, $recording);
            $request->attributes->set(Progress::ATTRIBUTE, new Progress);
        }

        // Null in a panel with no login, and with nobody signed in.
        $session = $this->sessions->sessionOf($request, $panel);

        $request->attributes->set(CurrentSession::FOUND, $session);
        $recording->foundSignedIn($session);

        $response = $next($request);

        if ($opensAPage) {
            $this->keepTheWayThatLedAway($request, $panel, $recording, $response);
        }

        // The API said, in the middle of the request, that the token is no longer good.
        if ($session === null || ! property_exists($response, 'exception') || ! $response->exception instanceof UnauthenticatedException) {
            return $response;
        }

        // Another request exchanged the token meanwhile and the person is still
        // signed in, or the session is over and was forgotten. Either way what
        // was being read is asked for again, and answers for whoever is there
        // now: a page that requires a session sends to the login, an open one
        // goes on with nobody signed in. Anything else is answered as it failed.
        $this->sessions->afterTheApiRefused($request, $panel, $session, $recording);

        if (! $request->isMethod('GET')) {
            return $response;
        }

        $again = new RedirectResponse($request->getRequestUri());

        // This request is never drawn either: its record, which says the API refused the token, waits as any other.
        if ($opensAPage) {
            $this->keepTheWayThatLedAway($request, $panel, $recording, $again);
        }

        return $again;
    }

    /**
     * The request answered with a redirect, so it is never drawn: a
     * middleware answered it, or the page, or a screen of Trama such as the
     * gallery. For a panel the debug plugin watches, its record waits in the
     * session for the page the person ends up on. Anywhere else nothing is done.
     */
    private function keepTheWayThatLedAway(Request $request, Panel $panel, Recording $recording, Response $response): void
    {
        $progress = Progress::of($request);
        $route = $request->route();

        $location = $response->headers->get('Location');

        if (! $response->isRedirection() || ! is_string($location) || $progress === null || ! $route instanceof Route || ! $this->debug->watches($panel)) {
            return;
        }

        // When the request arrived, every middleware passed and what they guard answered. Unless the middleware was
        // asked again later, for a block of the page, and one of them answered then: that is who sent the person away.
        $steps = $recording->answersOfTheLastAsking()
            ?? $this->trail->ofRoute($route, $progress, $progress->hasArrived() ? null : $response);

        $this->ledHere->keep($request, $panel, $recording->record($steps, new SentElsewhere(Recording::pathOf($location))));
    }
}
