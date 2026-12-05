<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A marker in the list of middleware of a page. It guards nothing: it notes,
 * with the request, that the list got this far, which is how
 * Trama tells which middleware answered when one did.
 *
 * It is put in front of each middleware declared for a page only where
 * somebody reads it: on the routes of a panel that names the debug plugin,
 * in debug mode, and for the update of a block of a panel that names a
 * plugin. Anywhere else the list of a page is what was declared, and nothing
 * more.
 *
 * @internal
 */
final readonly class NotesTheStep
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $position): Response
    {
        Progress::of($request)?->reached((int) $position);

        return $next($request);
    }
}
