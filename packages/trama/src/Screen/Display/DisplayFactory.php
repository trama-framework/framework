<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use LogicException;

/**
 * Builds the values of a display.
 */
final readonly class DisplayFactory
{
    /**
     * A value: its label, and its text already written. A text that is null
     * or empty is missing: the label stays, and a short dash takes its place.
     */
    public function value(string $label, ?string $text): DisplayValue
    {
        return new DisplayValue($label, $text);
    }

    /**
     * Keys and values: a map of the record, such as its headers or its
     * metadata, drawn as two columns under the label, a key and its value in
     * each line, in the order of the map. A long map shows its first lines
     * and says how many more it has. A value is written as it is; a yes or no
     * as "true" or "false"; null as the short dash. A map that is null or
     * empty is missing: the label stays, and a short dash takes its place.
     *
     * @param  ?array<array-key, scalar|null>  $entries
     * @param  int  $shown  how many lines are shown, at most
     */
    public function keyValues(string $label, ?array $entries, int $shown = 10): DisplayValue
    {
        if ($shown < 1) {
            throw new LogicException("The keys and values [{$label}] show at least 1 line, and were given {$shown}.");
        }

        return new DisplayValue($label, $entries === null || $entries === [] ? null : (string) count($entries))->withEntries($entries ?? [], $shown);
    }
}
