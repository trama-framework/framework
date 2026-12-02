<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use RuntimeException;

/**
 * A call to an API failed. It is the parent of the five exceptions that have a
 * status of their own, and the one thrown for every other failure.
 */
class ApiException extends RuntimeException
{
    /**
     * @param  int  $status  The status of the answer, or 0 when the API did not answer at all.
     */
    final public function __construct(
        public readonly int $status,
        public readonly ApiError $error,
    ) {
        parent::__construct($error->message);
    }

    /** The exception of a status. */
    public static function ofStatus(int $status, ApiError $error): self
    {
        return match ($status) {
            401 => new UnauthenticatedException($status, $error),
            403 => new ForbiddenException($status, $error),
            404 => new NotFoundException($status, $error),
            409 => new ConflictException($status, $error),
            422 => new ValidationException($status, $error),
            default => new self($status, $error),
        };
    }
}
