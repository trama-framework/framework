<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * Where a piece is drawn: in the cell of a table, among the values of a
 * display, or on a page among its blocks. A piece of Trama may look
 * otherwise in one of them, by default: an icon is large and grey on a page.
 *
 * @internal
 */
enum Place
{
    case Cell;
    case Display;
    case Page;
}
