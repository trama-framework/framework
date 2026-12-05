<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Response;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Trama\Record\MiddlewareAnswer;
use Trama\Record\MiddlewarePlace;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\Refused;
use Trama\Record\Unknown;
use Trama\Screen\Http\FindsTheSession;
use Trama\Screen\Http\MiddlewareTrail;
use Trama\Screen\Http\Progress;
use Trama\Tests\Fixtures\Guards\Mark;

/*
 * What each middleware of a page answered is worked out afterwards, from the
 * list the router ran and the markers that were reached. The router sorts
 * that list by its priorities, and may move a middleware away from its
 * marker: then two stand between two markers, and it cannot be told which
 * one answered.
 */

/**
 * A route with middleware declared the way a panel writes it, and the list
 * the router runs for it, with a marker in front of each one.
 *
 * @param  list<string>  $declared
 * @return array{Route, list<mixed>}
 */
function routeGuardedBy(array $declared): array
{
    $route = new Route('GET', '/somewhere', ['uses' => fn (): string => '']);
    $route->action['trama_middleware'] = $declared;
    $route->action['trama_middleware_places'] = array_fill(0, count($declared), 'route');

    return [$route, app('router')->resolveMiddleware([FindsTheSession::class, ...app(MiddlewareTrail::class)->marked($declared)])];
}

/**
 * @param  list<MiddlewareStep>  $steps
 * @return list<array{string, MiddlewareAnswer}>
 */
function answersOf(array $steps): array
{
    return array_map(static fn (MiddlewareStep $step): array => [$step->name, $step->answer], $steps);
}

it('says it cannot tell which one answered when the router moved a middleware next to another', function (): void {
    // The limit has a priority and the permission has one after it: the router runs the limit first, whatever was written.
    [$route, $ran] = routeGuardedBy(['can:delete', 'throttle:60,1']);

    $names = array_map(static fn (mixed $name): string => is_string($name) ? explode(':', $name)[0] : 'a closure', $ran);

    expect(array_search(ThrottleRequests::class, $names, true))->toBeLessThan(array_search(Authorize::class, $names, true));

    // The first marker was reached, the second was not, and both stand between them.
    $progress = new Progress;
    $progress->reached(0);

    $steps = app(MiddlewareTrail::class)->steps($route, $ran, $progress, new Response('', 403));

    expect(answersOf($steps))->toEqual([
        ['can:delete', new Unknown],
        ['throttle:60,1', new Unknown],
    ])->and($steps[0]->declaredIn)->toBe(MiddlewarePlace::Route);
});

it('says every one passed when the request arrived, moved or not', function (): void {
    [$route, $ran] = routeGuardedBy(['can:delete', 'throttle:60,1']);

    $progress = new Progress;
    $progress->reached(0);
    $progress->reached(1);
    $progress->arrived();

    expect(answersOf(app(MiddlewareTrail::class)->steps($route, $ran, $progress, null)))->toEqual([
        ['can:delete', new Passed],
        ['throttle:60,1', new Passed],
    ]);
});

it('tells which one answered when it stands alone between two markers, and lists what never ran as not reached', function (): void {
    [$route, $ran] = routeGuardedBy([Mark::class.':first', 'throttle:60,1', Mark::class.':last']);

    $progress = new Progress;
    $progress->reached(0);
    $progress->reached(1);

    expect(answersOf(app(MiddlewareTrail::class)->steps($route, $ran, $progress, new Response('', 429))))->toEqual([
        [Mark::class.':first', new Passed],
        ['throttle:60,1', new Refused(429)],
        [Mark::class.':last', new NotReached],
    ]);
});

it('tells which one answered without markers only when one alone was declared', function (): void {
    $route = new Route('GET', '/somewhere', ['uses' => fn (): string => '']);
    $route->action['trama_middleware'] = ['throttle:60,1'];
    $route->action['trama_middleware_places'] = ['panel'];

    $one = app(MiddlewareTrail::class)->steps($route, app('router')->resolveMiddleware([FindsTheSession::class, 'throttle:60,1']), new Progress, new Response('', 429));

    $route->action['trama_middleware'] = [Mark::class.':first', 'throttle:60,1'];
    $route->action['trama_middleware_places'] = ['panel', 'route'];

    $two = app(MiddlewareTrail::class)->steps($route, app('router')->resolveMiddleware([FindsTheSession::class, Mark::class.':first', 'throttle:60,1']), new Progress, new Response('', 429));

    expect(answersOf($one))->toEqual([['throttle:60,1', new Refused(429)]])
        ->and($one[0]->declaredIn)->toBe(MiddlewarePlace::Panel)
        ->and(answersOf($two))->toEqual([
            [Mark::class.':first', new Unknown],
            ['throttle:60,1', new Unknown],
        ]);
});
