<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Routing\MiddlewareNameResolver;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;
use Trama\Record\MiddlewarePlace;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\Recording;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\Unknown;
use Trama\Screen\Panel\PanelRoutes;

/**
 * Works out what each middleware declared for a page answered in one request,
 * from what Trama knows afterwards: the list that ran, in the order the
 * router ran it, and how far the request got in it (Progress): the markers
 * that were reached, whether it got to what the list guards, and the answer
 * when it did not.
 *
 * Nothing is intercepted. A middleware in front of the last marker reached
 * let the request through. The one between that marker and the next answered,
 * and the ones after it were not reached. With no markers, a request that
 * arrived says every middleware passed, and one that did not arrive says
 * which one answered only when there was one alone. What cannot be told is
 * said so. Every middleware declared for the page is listed, in order.
 *
 * @internal
 */
final readonly class MiddlewareTrail
{
    public function __construct(private Router $router) {}

    /**
     * The middleware declared for a page, each in front of a marker.
     *
     * @param  array<mixed>  $declared
     * @return list<mixed>
     */
    public function marked(array $declared): array
    {
        $marked = [];

        foreach (array_values($declared) as $position => $middleware) {
            $marked[] = NotesTheStep::class.':'.$position;
            $marked[] = $middleware;
        }

        return $marked;
    }

    /**
     * What guards the update of a block of a page: the middleware declared
     * for the page and the step that finds the session, in the order the
     * router runs them when the page opens.
     *
     * The router sorts the whole list of a route by its priorities, with
     * what the application put around the panel, and that can move a
     * declared middleware ahead of another. So the whole list is resolved
     * and sorted here as the router does it, and only then is what surrounds
     * the panel left out: it does not run on the update of a block.
     *
     * @param  bool  $marked  whether a marker stands in front of each declared middleware, for whoever reads what each one answered
     * @return list<mixed>
     */
    public function ofBlock(Route $route, bool $marked): array
    {
        $declared = $route->getAction(PanelRoutes::MIDDLEWARE);
        $declared = is_array($declared) ? array_values($declared) : [];

        // The list of the route as it was written: what surrounds the panel, the step that finds the session, what was declared.
        $written = $route->gatherMiddleware();
        $step = array_search(FindsTheSession::class, $written, true);
        $around = is_int($step) ? array_slice($written, 0, $step) : [];

        $sorted = $this->router->resolveMiddleware([...$around, FindsTheSession::class, ...($marked ? $this->marked($declared) : $declared)], $route->excludedMiddleware());

        $kept = [FindsTheSession::class];

        foreach ($declared as $middleware) {
            $kept = [...$kept, ...$this->resolved($middleware)];
        }

        return array_values(array_filter($sorted, fn (mixed $middleware): bool => $this->marker($middleware) !== null || in_array($middleware, $kept, true)));
    }

    /**
     * The steps of a request that came through the route of a page, run by the router.
     *
     * @param  ?Response  $answer  what came back, when the request did not arrive
     * @return list<MiddlewareStep>
     */
    public function ofRoute(Route $route, Progress $progress, ?Response $answer): array
    {
        return $this->steps($route, $this->router->gatherRouteMiddleware($route), $progress, $answer);
    }

    /**
     * @param  array<mixed>  $ran  the list that ran, as the router resolved and sorted it
     * @param  ?Response  $answer  what came back, when the request did not arrive
     * @return list<MiddlewareStep>
     */
    public function steps(Route $route, array $ran, Progress $progress, ?Response $answer): array
    {
        $declared = $route->getAction(PanelRoutes::MIDDLEWARE);
        $places = $route->getAction(PanelRoutes::PLACES);

        if (! is_array($declared) || $declared === []) {
            return [];
        }

        $declared = array_values($declared);
        $ran = array_values($ran);
        $places = is_array($places) ? array_values($places) : [];
        $arrived = $progress->hasArrived();
        $reached = $progress->reachedMarkers();

        // Where the search starts, the last marker reached, and the first one that was not.
        $start = array_search(FindsTheSession::class, $ran, true);
        $last = is_int($start) ? $start : -1;
        $next = count($ran);

        foreach ($ran as $index => $middleware) {
            $marker = $this->marker($middleware);

            if ($marker === null) {
                continue;
            }

            if (in_array($marker, $reached, true)) {
                $last = max($last, $index);
            } elseif ($index > $last) {
                $next = min($next, $index);
            }
        }

        // Each middleware that ran belongs to the first declared entry it comes from: a group is several.
        $comesFrom = array_map($this->resolved(...), $declared);

        /** @var array<int, list<'passed'|'candidate'|'not reached'>> $fates what became of the middleware of each declared entry */
        $fates = [];
        $candidates = [];

        foreach ($ran as $index => $middleware) {
            if ($this->marker($middleware) !== null || (is_int($start) && $index <= $start)) {
                continue;
            }

            $owner = null;

            foreach ($comesFrom as $position => $names) {
                if (in_array($middleware, $names, true)) {
                    $owner = $position;

                    break;
                }
            }

            if ($owner === null) {
                continue;
            }

            $fate = match (true) {
                $arrived, $index < $last => 'passed',
                $index < $next => 'candidate',
                default => 'not reached',
            };

            $fates[$owner][] = $fate;

            if ($fate === 'candidate') {
                $candidates[$owner] = true;
            }
        }

        // One entry alone between two markers is the one that answered.
        $answered = count($candidates) === 1 ? array_key_first($candidates) : null;
        $steps = [];

        foreach ($declared as $position => $middleware) {
            $name = is_string($middleware) ? $middleware : 'Closure';
            $place = MiddlewarePlace::tryFrom(is_string($places[$position] ?? null) ? $places[$position] : '') ?? MiddlewarePlace::Route;
            $fate = array_values(array_unique($fates[$position] ?? []));

            if ($position === $answered && $answer !== null) {
                $location = $answer->headers->get('Location');

                $steps[] = new MiddlewareStep($name, $place, $answer->isRedirection() && is_string($location) ? new Redirected(Recording::pathOf($location)) : new Refused($answer->getStatusCode()));

                continue;
            }

            $steps[] = new MiddlewareStep($name, $place, match ($fate) {
                ['passed'] => new Passed,
                // It never ran: another one answered before it.
                ['not reached'] => new NotReached,
                default => new Unknown,
            });
        }

        return $steps;
    }

    private function marker(mixed $middleware): ?int
    {
        if (! is_string($middleware) || ! str_starts_with($middleware, NotesTheStep::class.':')) {
            return null;
        }

        return (int) substr($middleware, strlen(NotesTheStep::class) + 1);
    }

    /**
     * What the router runs for one declared entry: itself, the class of its alias, or the middleware of its group.
     *
     * @return list<string|Closure>
     */
    private function resolved(mixed $declared): array
    {
        if (! is_string($declared) && ! $declared instanceof Closure) {
            return [];
        }

        $resolved = MiddlewareNameResolver::resolve($declared, $this->router->getMiddleware(), $this->router->getMiddlewareGroups());
        $names = [];

        foreach (is_array($resolved) ? $resolved : [$resolved] as $name) {
            if (is_string($name) || $name instanceof Closure) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
