<?php

declare(strict_types=1);

namespace Trama;

use Illuminate\Contracts\Container\Container;
use LogicException;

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
        $instance = $this->container->make($class);

        if (! $instance instanceof $class) {
            throw new LogicException("The container did not build an instance of [{$class}].");
        }

        return $instance;
    }
}
