<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * Where a middleware of a page was declared.
 */
enum MiddlewarePlace: string
{
    /** In middleware() of the panel. */
    case Panel = 'panel';

    /** In middleware() of a resource. */
    case Resource = 'resource';

    /** On one route. */
    case Route = 'route';
}
