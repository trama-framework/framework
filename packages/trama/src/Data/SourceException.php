<?php

declare(strict_types=1);

namespace Trama\Data;

use LogicException;

/** A source was asked for something it was not written to do. */
final class SourceException extends LogicException
{
    /** A default operation was called on a source that did not say where its records are. */
    public static function hasNoPath(string $source, string $operation): self
    {
        return new self("{$source} has no path. Define path() or override {$operation}().");
    }
}
