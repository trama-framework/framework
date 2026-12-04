<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Illuminate\Http\Request;
use LogicException;
use Trama\Data\Session;
use Trama\Screen\Http\FindsTheSession;

/**
 * Who is signed in to the panel a request is for. A middleware of a project
 * asks here, with the request it was handed:
 *
 *     $session = CurrentSession::from($request);
 *
 * It answers null when nobody is signed in, and on a request that is not for
 * a page of a panel. Trama finds the session before any middleware a panel, a
 * resource or a route declared runs, so where a middleware is written in
 * that list does not change the answer. Nothing is kept here: the answer is
 * read from the request each time.
 *
 * A page and its blocks receive the same session in their DataContext, and a
 * source written by hand asks for it in its constructor.
 */
final readonly class CurrentSession
{
    /**
     * The name, among the attributes of a request, of what was found for it.
     *
     * @internal
     */
    public const string FOUND = 'trama.session';

    /**
     * The session of whoever is signed in, for this request, or null.
     */
    public static function from(Request $request): ?Session
    {
        if ($request->attributes->has(self::FOUND)) {
            $session = $request->attributes->get(self::FOUND);

            return $session instanceof Session ? $session : null;
        }

        // On a page of a panel the session is found before anything declared for
        // the page runs. Whoever asks earlier than that would be told "nobody",
        // which is not known yet: better a fault that says so.
        if (in_array(FindsTheSession::class, $request->route()?->middleware() ?? [], true)) {
            throw new LogicException(
                'CurrentSession::from() was asked who is signed in before Trama found it. The middleware that asks runs too early: '
                .'around the panel, or ahead of the session of Laravel in the middleware priority of the application. '
                .'Name it in middleware() of the panel, of a resource or of a route, and keep it out of the top of that priority.',
            );
        }

        return null;
    }
}
