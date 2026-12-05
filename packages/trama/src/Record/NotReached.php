<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * The answer of a middleware that never ran: one before it answered.
 */
final readonly class NotReached extends MiddlewareAnswer {}
