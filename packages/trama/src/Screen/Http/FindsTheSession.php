<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Instantiator;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Auth\SessionGuard;
use Trama\Screen\Panel\Panel;

/**
 * The one step Trama puts in front of the middleware of a page. It guards
 * nothing: it finds who is signed in to the panel and leaves it with the
 * request, where CurrentSession reads it. So every middleware declared for
 * the page sees the same, wherever it is written in the list.
 *
 * @internal
 */
final readonly class FindsTheSession
{
    public function __construct(
        private Instantiator $instantiator,
        private SessionGuard $sessions,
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

        // Null in a panel with no login, and with nobody signed in.
        $session = $this->sessions->sessionOf($request, $panel);

        $request->attributes->set(CurrentSession::FOUND, $session);

        $response = $next($request);

        // The API said, in the middle of the request, that the token is no longer good.
        if ($session === null || ! property_exists($response, 'exception') || ! $response->exception instanceof UnauthenticatedException) {
            return $response;
        }

        // Another request exchanged the token meanwhile and the person is still
        // signed in, or the session is over and was forgotten. Either way what
        // was being read is asked for again, and answers for whoever is there
        // now: a page that requires a session sends to the login, an open one
        // goes on with nobody signed in. Anything else is answered as it failed.
        $this->sessions->afterTheApiRefused($request, $panel, $session);

        return $request->isMethod('GET') ? new RedirectResponse($request->getRequestUri()) : $response;
    }
}
