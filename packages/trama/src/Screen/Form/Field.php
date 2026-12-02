<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * One field of a form.
 *
 * @template-covariant TViewData of object
 */
abstract class Field
{
    private ?string $label = null;

    private bool $required = false;

    private bool $disabled = false;

    private ?string $replacedView = null;

    final public function __construct(public readonly string $name) {}

    /**
     * The Blade view that draws the field. It receives one variable, $data.
     * A class of a project overrides this to use its own view everywhere.
     */
    abstract public function view(): string;

    /**
     * Uses another view for this field, at this place of use only.
     * The view receives the same $data.
     */
    public function useView(string $view): static
    {
        $this->replacedView = $view;

        return $this;
    }

    /**
     * What the view receives: the common part of every field, and what this field adds.
     *
     * @return TViewData
     */
    abstract public function viewData(FieldViewData $field): object;

    /** The label of the field. Without it, the label is written from the name of the field. */
    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Presentation validation. The API still validates.
     */
    public function required(): static
    {
        $this->required = true;

        return $this;
    }

    /** Shows the field with its value and does not let the person change it. */
    public function disabled(): static
    {
        $this->disabled = true;

        return $this;
    }

    /**
     * The label given to the field, or one made from its name:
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

    /**
     * The view given at the place of use, or the one of the class.
     */
    final public function resolvedView(): string
    {
        return $this->replacedView ?? $this->view();
    }

    /** Whether the field was marked as required. */
    final public function isRequired(): bool
    {
        return $this->required;
    }

    /** Whether the field was marked as disabled. */
    final public function isDisabled(): bool
    {
        return $this->disabled;
    }
}
