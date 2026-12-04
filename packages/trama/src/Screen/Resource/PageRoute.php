<?php

declare(strict_types=1);

namespace Trama\Screen\Resource;

use Closure;
use Trama\Screen\Page\Page;

/**
 * One address of a panel and the page it opens.
 */
final class PageRoute
{
    /**
     * @internal
     *
     * @var list<string|Closure>
     */
    public private(set) array $middleware = [];

    /**
     * @internal A project builds a route with the route factory.
     *
     * @param  class-string<Page>  $pageClass
     */
    public function __construct(
        public readonly string $path,
        public readonly string $pageClass,
    ) {}

    /**
     * Middleware for this page alone, such as RequireSession or a guard of
     * the project. It comes after the middleware of the panel and of the
     * resource, and guards the page and every update of its blocks.
     *
     * @param  list<string|Closure>  $middleware  as Laravel takes it: a class, an alias, a group, "name:parameters" or a closure
     */
    public function middleware(array $middleware): static
    {
        $this->middleware = [...$this->middleware, ...$middleware];

        return $this;
    }
}
