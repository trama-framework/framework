<?php

declare(strict_types=1);

namespace Trama;

use Illuminate\Contracts\Container\Container;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;
use Trama\Data\Api\Apis;
use Trama\Data\Session;

/**
 * Builds an object of a class named by a project (a panel, a theme), with its
 * services injected through the constructor.
 *
 * @internal
 */
final readonly class Instantiator
{
    public function __construct(private Container $container) {}

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function make(string $class): object
    {
        return $this->built($class, []);
    }

    /**
     * Builds an object for one person. What its constructor asks for by the
     * type Apis or Session is what is handed over here, and everything else
     * comes from the container, which knows neither of the two.
     *
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function makeFor(string $class, Apis $apis): object
    {
        $handed = [];

        foreach (new ReflectionClass($class)->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();

            if (! $type instanceof ReflectionNamedType) {
                continue;
            }

            if ($type->getName() === Apis::class) {
                $handed[$parameter->getName()] = $apis;
            }

            if ($type->getName() === Session::class) {
                $handed[$parameter->getName()] = $apis->session;
            }
        }

        return $this->built($class, $handed);
    }

    /**
     * Builds an object that may want to know who is signed in: a source
     * written by hand, on a page that is open. What its constructor asks for by the type Session is handed
     * over here, null included when nobody is signed in and the constructor
     * allows it. Everything else comes from the container.
     *
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function makeKnowing(string $class, ?Session $session): object
    {
        $handed = [];

        foreach (new ReflectionClass($class)->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();

            if (! $type instanceof ReflectionNamedType || $type->getName() !== Session::class) {
                continue;
            }

            if ($session === null && ! $type->allowsNull()) {
                throw new LogicException("[{$class}] asks for a Session in its constructor, and nobody is signed in here. Write ?Session and say what happens with nobody signed in, or require a session on the page that uses it: RequireSession, in the middleware of its route, of its resource or of its panel.");
            }

            $handed[$parameter->getName()] = $session;
        }

        return $this->built($class, $handed);
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @param  array<string, ?object>  $handed
     * @return T
     */
    private function built(string $class, array $handed): object
    {
        $instance = $this->container->make($class, $handed);

        if (! $instance instanceof $class) {
            throw new LogicException("The container did not build an instance of [{$class}].");
        }

        return $instance;
    }
}
