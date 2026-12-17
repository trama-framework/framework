<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Part\Labelled;

/**
 * The one drawing of a piece in a place. A piece that has a look of its own
 * there draws it, with the default of the place handed to it; any other
 * stands in the frame of the place: nothing in a cell, a box in a display and
 * on a page.
 *
 * @internal
 */
final class Places
{
    /**
     * @param  bool  $waiting  whether it is drawn while its display loads: a text has the grey bar of its size then
     */
    public static function draw(Piece $piece, Place $place, bool $waiting = false): string
    {
        $own = $piece instanceof DrawnInAPlace ? $piece->drawIn($place) : null;

        if ($own !== null) {
            return $own;
        }

        $drawn = match (true) {
            $waiting && $piece instanceof DrawnWhileWaiting => $piece->drawWaiting(),
            // On a page, a piece with a label is drawn under the label the page draws around it.
            $place === Place::Page && $piece instanceof Labelled => $piece->drawn(),
            default => $piece->draw(),
        };

        return match ($place) {
            Place::Cell => $drawn,
            Place::Display => '<div class="trama-display-piece">'.$drawn.'</div>',
            Place::Page => '<div class="trama-page-piece">'.$drawn.'</div>',
        };
    }
}
