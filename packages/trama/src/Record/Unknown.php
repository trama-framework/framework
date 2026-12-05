<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * The answer of a middleware when it cannot be told what it answered: the
 * router ran it next to another one, and one of the two answered.
 */
final readonly class Unknown extends MiddlewareAnswer {}
