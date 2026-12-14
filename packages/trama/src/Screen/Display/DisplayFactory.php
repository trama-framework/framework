<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Piece\PieceFactory;

/**
 * Builds the pieces of a display, in its function: a text with its label,
 * code, keys and values, a badge, and the sections, rows and stacks that
 * arrange them. A display only brings its record: it has no grid, and a
 * section gives the box and the columns. Every piece is the one of every
 * place: PieceFactory.
 */
final readonly class DisplayFactory extends PieceFactory {}
