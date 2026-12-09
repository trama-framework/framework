<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * The choices about the filters of a table, in its configuration.
 */
final class TableFiltersConfig
{
    private bool $onChange = false;

    private bool $labelsInside = false;

    /** The filters apply together, when the person presses "Apply" or Enter in a text. This is the default. */
    public function applyOnButton(): static
    {
        $this->onChange = false;

        return $this;
    }

    /**
     * The filters apply as a field changes, and there is no "Apply": a
     * select when an option is chosen, a text on Enter and when the person
     * leaves the field, never for each key. It holds for every filter of the
     * table.
     */
    public function applyOnChange(): static
    {
        $this->onChange = true;

        return $this;
    }

    /**
     * No label above the fields of the filters: with nothing chosen, the
     * label takes the place of the value, faded, and with a value chosen,
     * the value. A screen reader hears the label in every case. The (i) of a
     * hint goes inside the box.
     */
    public function labelsInside(): static
    {
        $this->labelsInside = true;

        return $this;
    }

    /**
     * Whether the labels stand inside the fields.
     *
     * @internal
     */
    public function hasLabelsInside(): bool
    {
        return $this->labelsInside;
    }

    /** Whether the filters apply as a field changes. */
    public function appliesOnChange(): bool
    {
        return $this->onChange;
    }
}
