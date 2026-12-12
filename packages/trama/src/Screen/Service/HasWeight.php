<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Weight;

/**
 * How heavy the letters of a component are. The component keeps it in its
 * property $weight.
 */
trait HasWeight
{
    /** How heavy the letters are. By default the weight of the component, or of its place. */
    public function weight(Weight $weight): static
    {
        return clone ($this, ['weight' => $weight]);
    }
}
