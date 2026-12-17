<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Trama\Answered;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\TextPiece;

/**
 * The function of a column, the second argument of its method in the column
 * factory: it receives the row and answers the text the cell shows, or null
 * for a missing one. It always runs, with an absent value too. With none,
 * the cell shows its value as its type writes it. For the column of each
 * type of value; a column of badges has none.
 */
trait WritesItsText
{
    /** Receives the row; typed for the project in the column factory. */
    private ?Closure $text = null;

    /**
     * A column of this name, with its function or with none.
     *
     * @internal Built by the column factory.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers
     */
    public static function of(string $name, ?Closure $text): self
    {
        return clone (new self($name), ['text' => $text]);
    }

    /**
     * What the cell of a row draws: the piece of its value, or, with a
     * function, the text the function answers for the row.
     *
     * @internal
     */
    protected function shown(TextPiece $value, mixed $row): Piece
    {
        if ($this->text === null) {
            return $value;
        }

        $text = ($this->text)($row);

        if ($text !== null && ! is_string($text)) {
            throw new ColumnException(Answered::refusal(
                "The column [{$this->name}] has a function that",
                'a text or null',
                $text,
                is_int($text) || is_float($text) ? 'The function of a column answers a text. Cast the number, as in (string) ($order->total * 2), or format it, as number_format() does.' : '',
            )->getMessage());
        }

        // The text the function wrote leads where the column leads.
        return new TextPiece($text, link: $value->link);
    }
}
