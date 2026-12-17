<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * The server of the browser tests answers every request in one process, and
 * the store of the session keeps what it read from one request to the next:
 * two browsers would share a session. Put in front of every request, it
 * makes the store start empty, so that each browser has the session its
 * cookie names, and only that one, as with a server of a process per request.
 */
final readonly class OneSessionPerBrowser
{
    public function __construct(private SessionManager $sessions) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->sessions->forgetDrivers();

        return $next($request);
    }
}
