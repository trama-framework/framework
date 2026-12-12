<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * A piece of Trama that has a look of its own in a place: it says it here,
 * with the default of that place, and is drawn as it says. For any other
 * place it answers null, and is drawn as every piece is there.
 *
 * @internal
 */
interface DrawnInAPlace
{
    /** The piece drawn in a place, with what that place gives it by default, or null to be drawn as any piece is there. */
    public function drawIn(Place $place): ?string;
}
