<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * One column of a table. It is bound to the property of the same name of each
 * row, and dots reach nested values.
 *
 * @template-covariant TViewData of object
 */
abstract class Column
{
    private ?string $label = null;

    private bool $sortable = false;

    final public function __construct(public readonly string $name) {}

    /**
     * The Blade view that draws one cell. It receives one variable, $data.
     */
    abstract public function view(): string;

    /**
     * What the view of a cell receives, for the value of one row.
     *
     * @return TViewData
     */
    abstract public function viewData(mixed $value): object;

    /** The label of the header. Without it, the label is written from the name of the column. */
    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Shows the control to sort by this column. The API does the sorting.
     */
    public function sortable(): static
    {
        $this->sortable = true;

        return $this;
    }

    /**
     * The label given to the column, or one made from its name:
     * "billingAddress.zipCode" becomes "Zip code".
     */
    final public function resolvedLabel(): string
    {
        if ($this->label !== null) {
            return $this->label;
        }

        $property = substr((string) strrchr('.'.$this->name, '.'), 1);
        $words = strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|[_-]+/', ' ', $property));

        return ucfirst(trim($words));
    }

    /** Whether the column was marked as sortable. */
    final public function isSortable(): bool
    {
        return $this->sortable;
    }
}
