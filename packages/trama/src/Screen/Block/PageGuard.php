<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Pipeline;
use LogicException;
use Symfony\Component\HttpFoundation\Response as Answer;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Trama\Record\Recording;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Http\MiddlewareTrail;
use Trama\Screen\Http\Progress;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelPages;

/**
 * Applies the middleware of a page for one block of it.
 *
 * The update of a block goes to the address of Livewire, not to the route of
 * its page, so what guards the page would not guard the block. Here the
 * middleware the panel, the resource and the route declared for the route
 * the block was drawn on is run again, once, for one block, in the order the
 * router runs it when the page opens: on a copy of the request aimed at the
 * address of the page, with that route on it. The address comes from what
 * the panel registered, never from the browser.
 *
 * Nothing is kept from one block to the next. Each one gets its own copy, and
 * the session a block uses is the one found for that copy, before its
 * middleware ran.
 *
 * @internal
 */
final readonly class PageGuard
{
    public function __construct(
        private PanelPages $pages,
        private UrlGenerator $url,
        private Container $container,
        private MiddlewareTrail $trail,
    ) {}

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  Recording  $recording  the record of this update of the block, and of nothing else
     * @param  string  $pageRoute  the route the block was drawn on, as the router writes it
     * @param  bool  $traced  whether somebody reads what each middleware answered: a plugin of the panel. Only then is a marker put in front of each one
     * @param  array<string, string>  $routeValues  the values of the address the page was opened at, by their names: the middleware runs for that address
     */
    public function pass(Request $request, string $panelClass, string $pageClass, string $pageRoute, Recording $recording, bool $traced, array $routeValues = []): Passage
    {
        $route = $this->pages->routeAt($panelClass, $pageClass, $pageRoute)
            ?? throw new LogicException("A block was started for the page [{$pageClass}] at [{$pageRoute}], and the panel [{$panelClass}] registered no such route for that page.");

        $page = Request::create(
            $this->url->toRoute($route, $routeValues, true),
            'GET',
            cookies: $request->cookies->all(),
            // The body of the update is not the body of a request to the page.
            server: array_diff_key($request->server->all(), ['CONTENT_TYPE' => 0, 'CONTENT_LENGTH' => 0, 'HTTP_CONTENT_TYPE' => 0, 'HTTP_CONTENT_LENGTH' => 0]),
        );

        if ($request->hasSession()) {
            $page->setLaravelSession($request->session());
        }

        // What is noted while the middleware runs is noted for this block, this time.
        $progress = new Progress;
        $page->attributes->set(Recording::ATTRIBUTE, $recording);
        $page->attributes->set(Progress::ATTRIBUTE, $progress);

        // A middleware that asks the request for its route finds the one of the page.
        $bound = (clone $route)->bind($page);
        $page->setRouteResolver(static fn () => $bound);

        $seen = null;

        // The step that finds the session and what was declared for the page, in
        // the order the router runs them when the page opens: with the pipeline
        // and the container of Laravel, so that a middleware is built, replaced
        // in a test, and answered for as it is when a page opens. A test that
        // turned every middleware off turned these off too.
        $list = $this->container->bound('middleware.disable') && $this->container->make('middleware.disable') === true
            ? []
            : $this->trail->ofBlock($route, $traced);

        $answer = new Pipeline($this->container)
            ->send($page)
            ->through($list)
            ->then(static function (Request $passed) use (&$seen, $progress): Answer {
                $seen = $passed;
                $progress->arrived();

                return new Response;
            });

        if ($seen instanceof Request) {
            return new Passage(CurrentSession::from($seen), null, middleware: $traced ? $this->trail->steps($route, $list, $progress, null) : []);
        }

        if (! $answer instanceof Answer) {
            throw new LogicException("The middleware of the page [{$pageClass}] answered something that is not a response.");
        }

        // A middleware stopped the block. A redirect is followed by the browser.
        if ($answer->isRedirection() && is_string($answer->headers->get('Location'))) {
            return new Passage(null, $answer->headers->get('Location'), middleware: $traced ? $this->trail->steps($route, $list, $progress, $answer) : []);
        }

        // A fault, not an answer: the pipeline of Laravel turned an exception that
        // is nobody's refusal into a 500. It goes up as any fault of the block does.
        $thrown = property_exists($answer, 'exception') ? $answer->exception : null;

        if ($thrown instanceof Throwable && $answer->getStatusCode() >= 500 && ! $thrown instanceof HttpExceptionInterface) {
            throw $thrown;
        }

        // Anything else is a refusal, whatever its status: this block alone stops.
        // What the middleware answered is shown to nobody but a plugin of the panel, in the record.
        return new Passage(null, null, refused: true, middleware: $traced ? $this->trail->steps($route, $list, $progress, $answer) : []);
    }
}
