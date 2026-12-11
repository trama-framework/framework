<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * One piece of what a place draws from Trama pieces, such as the cell of a
 * raw column: a text, a badge, an icon, a line break. Pieces flow inline, one
 * after the other, in the order written.
 *
 * Trama writes its pieces in PieceFactory. A project or a plugin may write
 * its own, and pass it as an instance: draw() answers its HTML, and escapes
 * every data it shows.
 */
interface Piece
{
    /** The HTML of the piece, its data escaped. */
    public function draw(): string;
}
