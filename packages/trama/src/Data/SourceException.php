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

    /** A path was built with an empty piece: an empty segment, or nothing where a value ends it. */
    public static function emptyInPath(string $source, string $operation, string $path): self
    {
        return new self("{$source} built the path [{$path}] for {$operation}(), and a value used to build it was empty: the path has an empty segment, or ends where a value was expected. Nothing was asked of the API.");
    }

    /** A filter that goes in the path has no value. */
    public static function emptyFilterInPath(string $source, string $operation, string $filter, string $path): self
    {
        return new self("{$source} puts the filter [{$filter}] in its path, and its value was empty when {$operation}() built [{$path}]. Nothing was asked of the API.");
    }

    /** A write was asked of a source written by hand that does not have it. */
    public static function doesNotWrite(string $source, string $operation): self
    {
        return new self("{$source} does not write: it has no {$operation}(). A source over an API extends ApiSource, which has it ready; a source written by hand overrides {$operation}(DataContext \$context).");
    }

    /** A write of one record was asked with no record in the context. */
    public static function hasNoRecord(string $source, string $operation): self
    {
        return new self("{$source} was asked to {$operation}() with no record: \$context->model is null. In the method of a submit it is the record of the form, written with ->record(). Nothing was asked of the API.");
    }

    /** A write that sends the values of a form was asked with none in the context. */
    public static function hasNoFormData(string $source, string $operation): self
    {
        return new self("{$source} was asked to {$operation}() with no values of a form: \$context->formData is null. It holds them in the method of a submit. Nothing was asked of the API.");
    }
}
