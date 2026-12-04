<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Guards;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Trama\Screen\Auth\CurrentSession;

/**
 * A middleware that only writes down what it saw: its name, who is signed
 * in, the request, and the route the request says it has. And that it was
 * told the answer had been sent.
 */
final class Mark
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $name): Response
    {
        config()->set('seen', [...config('seen', []), [
            'mark' => $name,
            'who' => CurrentSession::from($request)?->user->name,
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'page' => $request->route('pageClass'),
            'uri' => $request->route()?->uri(),
        ]]);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        config()->set('terminated', [...config('terminated', []), $request->path()]);
    }
}
