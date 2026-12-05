<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * How a request of a panel ended. This class is abstract: a request either
 * drew something (Drawn) or answered with a redirect (SentElsewhere).
 *
 * Who sent the person elsewhere is told by the steps of the record: a
 * middleware that did it has a step Redirected; when every step Passed, the
 * page, the login or another screen of Trama did it.
 */
abstract readonly class RequestEnd {}
