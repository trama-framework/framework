<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The server of the browser tests turns debug mode off while it answers a
 * request, whatever the test set. A test of something that is drawn only in
 * debug mode puts this in front of every request, to turn it on again.
 */
final class ServesInDebugMode
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        config()->set('app.debug', true);

        return $next($request);
    }
}
