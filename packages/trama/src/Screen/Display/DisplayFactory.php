<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use LogicException;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\PieceFactory;

/**
 * Builds the values of a display, and the pieces every place shares: a text,
 * a badge, code, a line across. A display stacks what it holds; newLine() has
 * nothing to break there, and is refused.
 */
final readonly class DisplayFactory extends PieceFactory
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

    /**
     * A grid of values and pieces, each in a cell of its own: ->columns(3,
     * from: Screen::Small) says how many columns it has from a screen up; without it, as many equal columns as items from
     * Screen::Medium, and under it everything stacks. Each item says how many
     * columns it takes with ->span(). A display with no grid lays its values
     * out as a list, side by side as many as fit.
     *
     * @param  list<Value|GridBlock|SectionBlock|Piece>  $values
     */
    public function grid(array $values): GridBlock
    {
        return new GridBlock($values);
    }
}
