<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;
use Trama\Screen\Weight;

/**
 * How heavy the letters of a component are, by screen. The component keeps it
 * in its property $weight, a ByScreen of its weights, null for the weight of
 * its place.
 */
trait HasWeight
{
    /**
     * How heavy the letters are, from that screen up, or on every screen with
     * no screen; written several times, the widest screen that applies wins.
     * By default the weight of the component, or of its place.
     */
    public function weight(Weight $weight, ?Screen $from = null): static
    {
        return clone ($this, ['weight' => $this->weight->at($weight, $from)]);
    }
}
