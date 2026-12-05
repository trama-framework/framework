<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * What a middleware answered in one request. This class is abstract: each
 * answer is one class below it, with only what that answer has: Passed,
 * Redirected, Refused, NotReached and Unknown.
 */
abstract readonly class MiddlewareAnswer {}
