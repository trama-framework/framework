<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use LogicException;

/**
 * One choice of a short list, every option in sight, a round button each:
 * for two to five options the person reads at once. A longer list is a
 * select. Its value is the value of the option chosen.
 *
 * @extends Field<RadioFieldViewData>
 */
class RadioField extends Field
{
    /** @var array<string, string> */
    private array $options = [];

    private bool $buttons = false;

    /**
     * The options drawn as buttons side by side, the one chosen pressed,
     * for a short choice read at a glance, such as a period or a view. It is
     * the same field: one choice, and the same keys of a keyboard.
     */
    public function buttons(): static
    {
        $this->buttons = true;

        return $this;
    }

    /**
     * The options, as value => label, in the order they are shown. There is
     * at least one.
     *
     * @param  array<string, string>  $options
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function view(): string
    {
        return 'trama::fields.radio';
    }

    public function viewData(FieldViewData $field): RadioFieldViewData
    {
        if ($this->options === []) {
            throw new LogicException("The radio [{$this->name}] has no option. Write them with options(['value' => 'Label', ...]).");
        }

        $options = [];

        foreach ($this->options as $value => $label) {
            $options[] = new SelectOption(value: (string) $value, label: $label);
        }

        return new RadioFieldViewData(field: $field, options: $options, buttons: $this->buttons);
    }
}
