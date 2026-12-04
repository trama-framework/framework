<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;
use Trama\Instantiator;
use Trama\Screen\Panel\Panel;

/**
 * The middleware that requires a session: with nobody signed in, it sends the
 * person to the login of the panel, to be brought back afterwards.
 *
 * It only requires. Who is signed in is found by Trama before any middleware
 * of the page runs, so where this one is written in a list changes nothing
 * for the ones around it.
 *
 * A page is guarded by it only where a project says so: in middleware() of
 * the panel, for every page, in middleware() of a resource, or on one route.
 * A page it does not guard is open. The panel has to name an authenticator,
 * which is what signs people in.
 */
final readonly class RequireSession
{
    /**
     * @internal It is built by the router, as any middleware.
     */
    public function __construct(
        private Instantiator $instantiator,
        private SessionGuard $guard,
    ) {}

    /**
     * Lets the request through when somebody is signed in, or answers with the way to the login.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (CurrentSession::from($request) !== null) {
            return $next($request);
        }

        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_subclass_of($panelClass, Panel::class)) {
            throw new LogicException('RequireSession guards a page of a panel. Name it in middleware() of the panel, of a resource, or on a route of one of them.');
        }

        return new RedirectResponse($this->guard->loginUrl($request, $this->instantiator->make($panelClass)));
    }
}
