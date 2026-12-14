<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Piece\PieceFactory;

/**
 * The pieces of the cell of a raw column: what the function of raw()
 * receives first. What stands side by side in a cell is a row, and one
 * under the other a stack: a cell has no grid, which is of a page only.
 */
final readonly class CellFactory extends PieceFactory {}
