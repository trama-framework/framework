<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * One middleware declared for a page, and what it answered in one request.
 */
final readonly class MiddlewareStep
{
    /**
     * @param  string  $name  the middleware as it was declared: a class, an alias, a group or "name:parameters". A closure is "Closure"
     * @param  MiddlewarePlace  $declaredIn  where it was declared
     * @param  MiddlewareAnswer  $answer  what it answered
     */
    public function __construct(
        public string $name,
        public MiddlewarePlace $declaredIn,
        public MiddlewareAnswer $answer,
    ) {}
}
