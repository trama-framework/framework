<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A middleware of a project that sends everybody to another page, and that
 * the router runs early: it is of a kind the priority of the router puts
 * ahead of a limit of requests.
 */
final class SendsAwayFirst implements AuthenticatesRequests
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // A test lets everybody stay for a moment, to have the block of the page before it is sent away.
        if (config('stay') === true) {
            return $next($request);
        }

        return new RedirectResponse('/watched/open');
    }
}
