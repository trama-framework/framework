<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use UnitEnum;

/**
 * A block that may have a name on its page: a table, a display, a form. The
 * block keeps it in its property $name.
 */
trait Named
{
    /**
     * Names the block on its page, with a case of an enum of the project:
     * ->name(CustomerBlock::Details). It is by this name that the method of
     * a submit says the block reloads, with ->reloadBlocks([CustomerBlock::Details]).
     * Two blocks of one page with the same name are refused.
     */
    public function name(UnitEnum $name): static
    {
        return clone ($this, ['name' => $name]);
    }
}
