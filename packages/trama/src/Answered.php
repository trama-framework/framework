<?php

declare(strict_types=1);

namespace Trama;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/**
 * What a function of a project answered, when it is not what it should be:
 * said the same way wherever Trama calls one, what came named the same way.
 *
 * @internal
 */
final class Answered
{
    /** What a value is, as a refusal names it: "a string", "HTML (an Htmlable)", "a int". */
    public static function describe(mixed $value): string
    {
        return match (true) {
            is_string($value) => 'a string',
            $value instanceof Htmlable => 'HTML (an Htmlable)',
            default => 'a '.get_debug_type($value),
        };
    }

    /**
     * The refusal of an answer that is not what it should be.
     *
     * @param  string  $subject  whose function it is, before "answered": "The column [total] has a format whose function"
     * @param  string  $expected  what it should have answered: "a text or null"
     * @param  string  $tail  what it answers instead, said after: "It answers $emptyState->title(...)."
     */
    public static function refusal(string $subject, string $expected, mixed $answered, string $tail = ''): LogicException
    {
        return new LogicException("{$subject} answered something that is not {$expected}: ".self::describe($answered).'.'.($tail === '' ? '' : ' '.$tail));
    }
}
