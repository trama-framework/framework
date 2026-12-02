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
        $value = Env::get($name);

        return is_string($value) && $value !== '' ? $value : throw EnvironmentException::notSet($name);
    }

    /** The value of a variable, as an integer. */
    public function int(string $name): int
    {
        $value = $this->string($name);

        return preg_match('/^-?\d+$/', $value) === 1 ? (int) $value : throw EnvironmentException::wrongType($name, 'an integer', $value);
    }
}
