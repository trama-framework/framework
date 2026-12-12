<?php

declare(strict_types=1);

namespace Trama;

/**
 * The checks a choice of a configuration goes through, each written once:
 * what fails is a ConfigException, which the reader of the configuration
 * turns into a refusal naming the class that wrote it.
 *
 * @internal
 */
final class ConfigCheck
{
    /**
     * A whole number of at least $least.
     *
     * @param  string  $what  the sentence before "at least": "A call to an API waits"
     * @param  string  $unit  what is counted, in the singular: "second"
     */
    public static function atLeast(int $value, int $least, string $what, string $unit): int
    {
        if ($value < $least) {
            throw new ConfigException("{$what} at least {$least} {$unit}".($least === 1 ? '' : 's').", and it was given {$value}.");
        }

        return $value;
    }

    /**
     * A name with at least one character.
     *
     * @param  string  $what  the sentence before "at least one character": "The field a list is sorted by has"
     */
    public static function named(string $name, string $what): string
    {
        if (trim($name) === '') {
            throw new ConfigException("{$what} at least one character, and it was given an empty one.");
        }

        return $name;
    }
}
