<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Guards;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A middleware of a project that writes down that it ran, next to what Mark
 * writes: together they say in which order the router ran them. A test gives
 * it a priority, as an application does.
 */
final class WritesItsPlace
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        config()->set('seen', [...config('seen', []), ['mark' => 'with a priority']]);

        return $next($request);
    }
}
