<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\VerticalAlignment;

/**
 * Where what a block holds stands in the height it has. The block keeps it in
 * its property $verticalAlignment.
 */
trait AlignsInHeight
{
    /**
     * Where what it holds stands in the height it has left, when it is
     * taller than what it holds, as in a grid that stretch()es: at the top,
     * the default, in the middle or at the bottom. In a grid, each item
     * stands so in the height of its row. With no room left it shows no
     * difference, and it is not refused: the same container may stretch on a
     * wide screen and stack on a phone.
     */
    public function verticalAlignment(VerticalAlignment $alignment): static
    {
        return clone ($this, ['verticalAlignment' => $alignment]);
    }
}
