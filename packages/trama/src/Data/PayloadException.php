<?php

declare(strict_types=1);

namespace Trama\Data;

use RuntimeException;

/**
 * An attribute of a payload is missing, or is not of the type that was asked for.
 */
final class PayloadException extends RuntimeException
{
    /** The attribute is not in the payload, or is null. */
    public static function missing(string $attribute): self
    {
        return new self("The attribute [{$attribute}] is missing from the payload.");
    }

    /** The attribute is in the payload with a value of another type. */
    public static function wrongType(string $attribute, string $expected, mixed $value): self
    {
        return new self("The attribute [{$attribute}] of the payload should be {$expected}, and it is ".self::describe($value).'.');
    }

    private static function describe(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'a boolean',
            is_int($value) => "the integer {$value}",
            is_float($value) => "the float {$value}",
            is_string($value) => "the string \"{$value}\"",
            is_array($value) => array_is_list($value) ? 'a list' : 'an object',
            default => get_debug_type($value),
        };
    }
}
