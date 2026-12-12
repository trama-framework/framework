<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\HasLabel;
use Trama\Screen\Part\Label;

/**
 * One field of a form.
 *
 * @template-covariant TViewData of object
 */
abstract class Field
{
    use HasLabel;

    private ?Label $label = null;

    private bool $required = false;

    private bool $disabled = false;

    private ?string $replacedView = null;

    private ?string $hint = null;

    private ?string $prefix = null;

    private ?string $suffix = null;

    private ?Icon $prefixIcon = null;

    private ?Icon $suffixIcon = null;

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
        return clone ($this, ['replacedView' => $view]);
    }

    /**
     * What the view receives: the common part of every field, and what this field adds.
     *
     * @return TViewData
     */
    abstract public function viewData(FieldViewData $field): object;

    /**
     * A short text that explains the field: an (i) next to its label, with
     * the text in a tooltip. What Trama has to say of the field goes in the
     * same tooltip, under it.
     */
    public function hint(string $text): static
    {
        return clone ($this, ['hint' => $text]);
    }

    /** A short text inside the box, before the value. It is only read: nothing happens on a click. */
    public function prefix(string $text): static
    {
        return clone ($this, ['prefix' => $text]);
    }

    /** A short text inside the box, after the value. It is only read: nothing happens on a click. */
    public function suffix(string $text): static
    {
        return clone ($this, ['suffix' => $text]);
    }

    /** An icon inside the box, before the value. It is only seen: nothing happens on a click. */
    public function prefixIcon(Icon $icon): static
    {
        return clone ($this, ['prefixIcon' => $icon]);
    }

    /** An icon inside the box, after the value. It is only seen: nothing happens on a click. */
    public function suffixIcon(Icon $icon): static
    {
        return clone ($this, ['suffixIcon' => $icon]);
    }

    /**
     * The hint of the project, or null.
     *
     * @internal
     */
    final public function resolvedHint(): ?string
    {
        return $this->hint;
    }

    /**
     * What stands inside the box before the value: a text, an icon, or nothing.
     *
     * @internal
     *
     * @return array{text: ?string, icon: ?Icon}
     */
    final public function resolvedPrefix(): array
    {
        return ['text' => $this->prefix, 'icon' => $this->prefixIcon];
    }

    /**
     * What stands inside the box after the value: a text, an icon, or nothing.
     *
     * @internal
     *
     * @return array{text: ?string, icon: ?Icon}
     */
    final public function resolvedSuffix(): array
    {
        return ['text' => $this->suffix, 'icon' => $this->suffixIcon];
    }

    /**
     * Whether the field draws a prefix and a suffix inside its box. A field
     * that has no box of a text, or none they fit in, does not.
     *
     * @internal
     */
    public function drawsAffixes(): bool
    {
        return false;
    }

    /**
     * Presentation validation. The API still validates.
     */
    public function required(): static
    {
        return clone ($this, ['required' => true]);
    }

    /** Shows the field with its value and does not let the person change it. */
    public function disabled(): static
    {
        return clone ($this, ['disabled' => true]);
    }

    /**
     * The label given to the field, or one made from its name:
     * "billingAddress.zipCode" becomes "Zip code".
     */
    final public function resolvedLabel(): string
    {
        return $this->resolvedLabelPart()->text;
    }

    /**
     * The label with its style: the one given with label(), or one made from
     * its name.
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
