<?php

declare(strict_types=1);

namespace Trama;

use Closure;
use LogicException;

/**
 * Reads the configuration of a class a project wrote: an API contract, a
 * source, a table, an authenticator. A choice still written as a method of
 * its own, which Trama would never call, is refused with where it is written
 * now; a choice given a value that makes no sense is refused with the class
 * named. The same rules, in the same words, wherever a configuration is read.
 *
 * @internal
 */
final readonly class ConfigReader
{
    /**
     * Refuses a class that still has a method Trama no longer calls.
     *
     * @param  object|string  $owner  the class, or its name
     * @param  string  $kind  what the class is, as a message names it: "API contract", "table"
     * @param  array<string, string>  $moved  each method that moved, and where its choice is written now
     * @param  string  $config  the class of the configuration its config() receives
     */
    public static function refuseMoved(object|string $owner, string $kind, array $moved, string $config): void
    {
        $class = is_object($owner) ? $owner::class : $owner;

        foreach ($moved as $method => $now) {
            if (method_exists($class, $method)) {
                throw new LogicException("The {$kind} [{$class}] has {$method}(), which Trama no longer calls. Write the choice in config({$config} \$config): {$now}.");
            }
        }
    }

    /**
     * What the config() of a class answers, with a choice that makes no
     * sense refused, naming the class.
     *
     * @template C
     *
     * @param  object|string  $owner  the class, or its name
     * @param  string  $kind  what the class is, as a message names it
     * @param  Closure(): C  $read
     * @return C
     */
    public static function read(object|string $owner, string $kind, Closure $read): mixed
    {
        try {
            return $read();
        } catch (ConfigException $refused) {
            $class = is_object($owner) ? $owner::class : $owner;

            throw new LogicException("The {$kind} [{$class}] wrote a choice that makes no sense in config(): ".$refused->getMessage(), previous: $refused);
        }
    }
}
