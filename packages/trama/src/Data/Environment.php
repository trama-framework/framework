<?php

declare(strict_types=1);

namespace Trama\Data;

use Illuminate\Support\Env;

/**
 * The environment variables of the application, read by name and by type.
 *
 * A class that needs one receives this in its constructor. A variable that is
 * not set throws an EnvironmentException that names it: nothing falls back to
 * an empty value.
 */
final readonly class Environment
{
    /** The value of a variable, as text. */
    public function string(string $name): string
    {
        return $this->nullableString($name) ?? throw EnvironmentException::notSet($name);
    }

    /** The value of a variable, as text, or null when it is not set. */
    public function nullableString(string $name): ?string
    {
        $value = Env::get($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** The value of a variable, as an integer. */
    public function int(string $name): int
    {
        return $this->nullableInt($name) ?? throw EnvironmentException::notSet($name);
    }

    /** The value of a variable, as an integer, or null when it is not set. */
    public function nullableInt(string $name): ?int
    {
        $value = $this->nullableString($name);

        if ($value === null) {
            return null;
        }

        return preg_match('/^-?\d+$/', $value) === 1 ? (int) $value : throw EnvironmentException::wrongType($name, 'an integer', $value);
    }

    /**
     * The value of a variable written as "true" or "false", or null when it
     * is not set or is written as anything else.
     *
     * @internal Until reading a switch from the environment is designed for a project.
     */
    public function nullableBool(string $name): ?bool
    {
        $value = Env::get($name);

        return is_bool($value) ? $value : null;
    }
}
