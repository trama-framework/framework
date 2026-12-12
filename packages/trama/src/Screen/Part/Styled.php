<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;
use LogicException;
use Trama\Answered;
use Trama\Data\Names;

/**
 * The style of an auxiliary part, given by the function a project writes:
 * it receives the style and answers it, changed.
 *
 * @internal
 */
final readonly class Styled
{
    /**
     * @template T of object
     *
     * @param  ?Closure(T): T  $style
     * @param  T  $default
     * @return T
     */
    public static function by(?Closure $style, object $default, string $method): object
    {
        if ($style === null) {
            return $default;
        }

        $styled = $style($default);

        if (! $styled instanceof $default) {
            $class = Names::shortClass($default::class);

            throw new LogicException("The function of {$method} answered ".Answered::describe($styled).". It receives the {$class} and answers it, changed: fn ({$class} \$style) => \$style->...().");
        }

        return $styled;
    }
}
