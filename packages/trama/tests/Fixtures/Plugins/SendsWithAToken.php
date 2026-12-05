<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A middleware of a project that sends the person away with a token in the query of the address. */
final class SendsWithAToken
{
    public const string TOKEN = 'planted-token-in-a-query-6c2d';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return new RedirectResponse('https://id.example.com/continue?token='.self::TOKEN.'&next=%2Fwatched%2Fopen');
    }
}
