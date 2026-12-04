<?php

declare(strict_types=1);

namespace Trama\Screen\Resource;

use Closure;
use Trama\Data\Model;
use Trama\Data\Source;

/**
 * A small index, extended by a project: it says that a set of pages is about
 * one source, and at which address each page opens.
 *
 * It has no table, no fields and no menu. Those belong to the table, to the
 * pages and to the panel.
 */
abstract class Resource
{
    /**
     * The source the pages of this resource are about.
     *
     * @return class-string<Source<Model>>
     */
    abstract public function source(): string;

    /**
     * Middleware for every route of this resource, such as a guard of the
     * project. It comes after the middleware of the panel. The default is none.
     *
     * @return list<string|Closure> as Laravel takes it: a class, an alias, a group, "name:parameters" or a closure
     */
    public function middleware(): array
    {
        return [];
    }

    /**
     * The addresses of the pages, written one by one.
     *
     * @return list<PageRoute>
     */
    abstract public function routes(RouteFactory $route): array;
}
