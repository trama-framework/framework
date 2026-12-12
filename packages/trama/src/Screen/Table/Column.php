<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\HasLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\VerticalAlignment;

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

    /** @var ByScreen<VerticalAlignment> where the content of its cells stands in the height of their row, on every screen and from each screen written */
    protected ByScreen $verticalAlignment;

    /** @var ByScreen<?Color> the colour of the text of its cells, on every screen and from each screen written; null is the one of the table */
    protected ByScreen $color;

    /** @var ByScreen<bool> whether what its cells hold breaks in lines, on every screen and from each screen written */
    protected ByScreen $wraps;

    final public function __construct(public readonly string $name)
    {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        /** @var ByScreen<VerticalAlignment> $inHeight */
        $inHeight = new ByScreen(VerticalAlignment::Top);
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<bool> $wraps */
        $wraps = new ByScreen(false);
        $this->horizontalAlignment = $across;
        $this->verticalAlignment = $inHeight;
        $this->color = $color;
        $this->wraps = $wraps;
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
