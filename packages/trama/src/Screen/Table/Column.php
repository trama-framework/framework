<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\HasLabel;
use Trama\Screen\Part\Label;

/**
 * One column of a table. It is bound to the property of the same name of each
 * row, and dots reach nested values.
 *
 * @template-covariant TViewData of object
 */
abstract class Column
{
    use HasLabel;

    private ?Label $label = null;

    private bool $sortable = false;

    /** @var ByScreen<?HorizontalAlignment> where the content of its cells stands across them, on every screen and from each screen written */
    protected ByScreen $horizontalAlignment;

    final public function __construct(public readonly string $name)
    {
        /** @var ByScreen<?HorizontalAlignment> $alignment */
        $alignment = new ByScreen(null);
        $this->horizontalAlignment = $alignment;
    }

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

    /**
     * Shows the control to sort by this column. The API does the sorting.
     */
    public function sortable(): static
    {
        return clone ($this, ['sortable' => true]);
    }

    /**
     * The label given to the column, or one made from its name:
     * "billingAddress.zipCode" becomes "Zip code".
     */
    final public function resolvedLabel(): string
    {
        return $this->resolvedLabelPart()->text;
    }

    /**
     * The label of the header with its style: the one given with label(), or
     * one made from its name.
     *
     * @internal
     */
    final public function resolvedLabelPart(): Label
    {
        if ($this->label !== null) {
            return $this->label;
        }

        $property = substr((string) strrchr('.'.$this->name, '.'), 1);
        $words = strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|[_-]+/', ' ', $property));

        return new Label(ucfirst(trim($words)));
    }

    /** Whether the column was marked as sortable. */
    final public function isSortable(): bool
    {
        return $this->sortable;
    }
}
