<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * A choice of one option from a fixed list, known when the screen is built.
 *
 * @extends Field<SelectFieldViewData>
 */
class SelectField extends Field
{
    /** @var array<string, string> */
    private array $options = [];

    private ?string $placeholder = null;

    private ?string $selected = null;

    /**
     * The options, as value => label, in the order they are shown.
     *
     * @param  array<string, string>  $options
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    /**
     * What the field shows while nothing is chosen.
     */
    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * For a filter of a table: the option that is already chosen when the
     * screen opens. It is not a default: the person clears it as any other
     * filter, and the list then shows everything. The value is one of the
     * options.
     */
    public function selected(string $value): static
    {
        $this->selected = $value;

        return $this;
    }

    /** The option that comes selected when this select is a filter, or null when none does. */
    final public function resolvedSelected(): ?string
    {
        return $this->selected;
    }

    /** Whether a value is one of the options. */
    final public function offers(string $value): bool
    {
        return array_key_exists($value, $this->options);
    }

    public function view(): string
    {
        return 'trama::fields.select';
    }

    public function viewData(FieldViewData $field): SelectFieldViewData
    {
        $options = [];

        foreach ($this->options as $value => $label) {
            // PHP turns a numeric key into an integer. A value is always text.
            $options[] = new SelectOption(value: (string) $value, label: $label);
        }

        $value = is_scalar($field->value) ? (string) $field->value : null;

        return new SelectFieldViewData(
            field: $field,
            options: $options,
            selectedLabel: $value === null ? null : ($this->options[$value] ?? null),
            placeholder: $this->placeholder ?? self::text('placeholder'),
            clearLabel: self::text('clear'),
            noOptionsMessage: self::text('no_options'),
        );
    }

    private static function text(string $key): string
    {
        $text = trans("trama::fields.select.{$key}");

        return is_string($text) ? $text : $key;
    }
}
