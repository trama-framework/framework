<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use LogicException;

/**
 * A number chosen by sliding, between a least and a most, in steps, with
 * the number chosen beside it: for a value read by its place, such as a
 * share or a level. Its value is the number.
 *
 * @extends Field<SliderFieldViewData>
 */
class SliderField extends Field
{
    private int|float $min = 0;

    private int|float $max = 100;

    private int|float $step = 1;

    /** The least and the most the slider reaches. The default is 0 to 100. */
    public function range(int|float $min, int|float $max): static
    {
        if ($max <= $min) {
            throw new LogicException("The slider [{$this->name}] reaches from a least to a larger most, and was given {$min} to {$max}.");
        }

        $this->min = $min;
        $this->max = $max;

        return $this;
    }

    /** How far one step goes. The default is 1. */
    public function step(int|float $step): static
    {
        if ($step <= 0) {
            throw new LogicException("The slider [{$this->name}] moves in steps larger than 0, and was given {$step}.");
        }

        $this->step = $step;

        return $this;
    }

    public function view(): string
    {
        return 'trama::fields.slider';
    }

    public function viewData(FieldViewData $field): SliderFieldViewData
    {
        return new SliderFieldViewData(field: $field, min: $this->min, max: $this->max, step: $this->step);
    }
}
