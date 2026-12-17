<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use ReflectionFunction;

/**
 * Reads the code of a case of a story from the file it was written in.
 *
 * The closure `fn () => $this->field->text('name')` is shown as
 * `$field->text('name')`: the way a project writes it.
 *
 * @internal
 */
final readonly class StoryCode
{
    public function of(Closure $build): string
    {
        $function = new ReflectionFunction($build);
        $file = $function->getFileName();
        $start = $function->getStartLine();
        $end = $function->getEndLine();

        if ($file === false || $start === false || $end === false) {
            return '';
        }

        $lines = array_slice((array) file($file, FILE_IGNORE_NEW_LINES), $start - 1, $end - $start + 1);
        $code = implode("\n", array_map(strval(...), $lines));

        // Everything before the body of the arrow function goes away, with what it is called with: the record a
        // skeleton is called with, the factories of an action.
        $code = (string) preg_replace('/^.*?fn \([^)]*\)(?:: [\\\\\w|<>]+)? => /s', '', $code);

        return $this->indentFromZero($this->dropWhatClosesTheCase(
            str_replace(['$this->field', '$this->column', '$this->display', '$this->block', '$this->emptyState', '$this->nextStep'], ['$field', '$column', '$display', '$block', '$emptyState', '$nextStep'], $code)
        ));
    }

    /**
     * The last line of a case also closes the call the closure was passed to.
     * Whatever closes more than the code opens is not part of the code.
     */
    private function dropWhatClosesTheCase(string $code): string
    {
        $code = rtrim($code, " \t\n,;");

        while (substr_count($code, ')') > substr_count($code, '(') && str_ends_with($code, ')')) {
            $code = rtrim(substr($code, 0, -1), " \t\n,");
        }

        while (substr_count($code, ']') > substr_count($code, '[') && str_ends_with($code, ']')) {
            $code = rtrim(substr($code, 0, -1), " \t\n,");
        }

        return $code;
    }

    private function indentFromZero(string $code): string
    {
        $lines = explode("\n", $code);
        $rest = array_filter(array_slice($lines, 1), fn (string $line): bool => trim($line) !== '');

        if ($rest === []) {
            return $code;
        }

        $indent = min(array_map(fn (string $line): int => strlen($line) - strlen(ltrim($line)), $rest));

        // A chain continues one level deeper than the line it started on, so that level is kept.
        // A list ends with its closing bracket at the level it started on, so nothing is kept.
        $last = ltrim((string) end($lines));

        if (! str_starts_with($last, ']') && ! str_starts_with($last, ')')) {
            $indent = max(0, $indent - 4);
        }

        return implode("\n", [
            $lines[0],
            ...array_map(fn (string $line): string => substr($line, min($indent, strlen($line) - strlen(ltrim($line)))), array_slice($lines, 1)),
        ]);
    }
}
