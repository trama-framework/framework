<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\StyleClasses;

/**
 * Where the content of each cell of a column stands: across the cell, with
 * horizontalAlignment(), and in the height of its row, with
 * verticalAlignment(), the services of every component, each by screen. For
 * a text column, a badge column and a raw column. It is of the cells alone:
 * HTML has no column the head could inherit from, and the head of a column
 * aligns its label with label('...', fn (LabelStyle $label) => $label->horizontalAlignment(...)).
 */
trait AlignsItsCells
{
    use AlignsAcross;
    use AlignsInHeight;

    /**
     * The classes of each cell: where its content stands in the height of the
     * row and across the cell, on every screen and from each screen written.
     *
     * @internal Called by the renderer of a table.
     */
    final public function cellClasses(): string
    {
        return trim(StyleClasses::verticalAlignment($this->verticalAlignment).' '.StyleClasses::horizontalAlignment($this->horizontalAlignment));
    }
}
