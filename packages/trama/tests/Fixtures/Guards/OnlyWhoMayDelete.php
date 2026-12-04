<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Guards;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Trama\Screen\Auth\CurrentSession;

/**
 * A guard of a project: of whoever is signed in, only who may delete
 * customers passes. It asks the request who is signed in, and leaves to
 * RequireSession what happens with nobody signed in.
 */
final class OnlyWhoMayDelete
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = CurrentSession::from($request);

        if ($session !== null && ! $session->hasScope('customers.delete')) {
            throw new AccessDeniedHttpException('Only for whoever may delete customers.');
        }

        return $next($request);
    }
}
