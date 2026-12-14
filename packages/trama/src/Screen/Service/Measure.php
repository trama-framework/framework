<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

/**
 * A measure written as CSS writes a length, as it reaches the page: the
 * text as it was written, up to where its value ends. It is never checked:
 * whether it is a length is for CSS to say. It is only kept alone, so that
 * it sets its one property and nothing else.
 *
 * @internal
 */
final readonly class Measure
{
    /** What opens a box of CSS, and what closes it. */
    private const array BOXES = ['(' => ')', '[' => ']', '{' => '}'];

    /**
     * The text as CSS reads it when it is the last thing of a style: its
     * value ends at the first semicolon outside a text in quotes, a comment
     * and a box, and what comes after it is not passed on; what is still
     * open at its end, a quote, a comment, a parenthesis, is closed there,
     * as CSS closes it at the end of a style. A declaration written after
     * it is therefore read as it would be alone.
     */
    public static function alone(string $text): string
    {
        // A line break ends a text in quotes in CSS, and is a space anywhere else: no measure is written with one.
        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
        $length = strlen($text);
        $value = '';
        // What closes each thing still open, the innermost last: a quote, the end of a comment, the end of a box, or "url" for an address written with no quotes.
        $open = [];

        for ($at = 0; $at < $length; $at++) {
            $character = $text[$at];
            $next = $text[$at + 1] ?? null;
            $inside = $open === [] ? null : $open[array_key_last($open)];

            if ($inside === '*/') {
                if ($character === '*' && $next === '/') {
                    $value .= '*/';
                    $at++;
                    array_pop($open);
                } else {
                    $value .= $character;
                }

                continue;
            }

            // A backslash takes the character after it as it is: at the very end it takes nothing, and is left out.
            if ($character === '\\') {
                $value .= $next === null ? '' : $character.$next;
                $at++;

                continue;
            }

            if ($inside === '"' || $inside === "'" || $inside === 'url') {
                $value .= $character;

                if ($character === ($inside === 'url' ? ')' : $inside)) {
                    array_pop($open);
                }

                continue;
            }

            if ($character === ';' && $open === []) {
                break;
            }

            $value .= $character;

            if ($character === '/' && $next === '*') {
                $value .= '*';
                $at++;
                $open[] = '*/';
            } elseif ($character === '"' || $character === "'") {
                $open[] = $character;
            } elseif ($character === '(' && self::isAnAddressWithNoQuotes($value, ltrim(substr($text, $at + 1)))) {
                $open[] = 'url';
            } elseif (isset(self::BOXES[$character])) {
                $open[] = self::BOXES[$character];
            } elseif ($character === $inside) {
                array_pop($open);
            }
        }

        foreach (array_reverse($open) as $closer) {
            $value .= $closer === 'url' ? ')' : $closer;
        }

        return trim($value);
    }

    /** Whether a parenthesis just read opens url() with its address written bare: CSS reads it up to the next parenthesis, quotes and all. */
    private static function isAnAddressWithNoQuotes(string $read, string $after): bool
    {
        return preg_match('/(?<![\w\\\\\x80-\xFF-])url\($/i', $read) === 1 && ! str_starts_with($after, '"') && ! str_starts_with($after, "'");
    }
}
