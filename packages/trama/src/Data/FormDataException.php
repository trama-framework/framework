<?php

declare(strict_types=1);

namespace Trama\Data;

use RuntimeException;

/**
 * A value of a form is not of the type it was asked as: what a person typed
 * is not a number, where a number was read. The message names the value.
 */
final class FormDataException extends RuntimeException
{
    /** The value of a form cannot be read as the type asked. */
    public static function wrongType(string $name, string $expected, mixed $value): self
    {
        return new self("The value [{$name}] of the form is not {$expected}: it is ".(is_scalar($value) ? 'the '.get_debug_type($value).' ['.var_export($value, true).']' : get_debug_type($value)).'.');
    }
}
