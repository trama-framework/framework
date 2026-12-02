<?php

declare(strict_types=1);

namespace Trama\Data;

use RuntimeException;

/** An environment variable is not set, or is not of the type that was asked for. */
final class EnvironmentException extends RuntimeException
{
    /** The variable is not set, or is empty. */
    public static function notSet(string $name): self
    {
        return new self("The environment variable [{$name}] is not set. Add it to the environment of the application, for example to its .env file.");
    }

    /** The variable is set to a value of another type. */
    public static function wrongType(string $name, string $expected, string $value): self
    {
        return new self("The environment variable [{$name}] should be {$expected}, and it is \"{$value}\".");
    }
}
