<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use LogicException;

/**
 * One choice of a short list, every option in sight, a round button each:
 * for two to five options the person reads at once. A longer list is a
 * select. Its value is the value of the option chosen.
 *
 * It is a select in all it takes, its options, the option it comes with, the
 * rules of a filter of a table, and is drawn another way: as round buttons,
 * or as buttons side by side with buttons().
 */
class RadioField extends SelectField
{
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
     * A radio has no box for a prefix or a suffix.
     *
     * @internal
     */
    public function drawsAffixes(): bool
    {
        return false;
    }

    public function view(): string
    {
        return $this->buttons ? 'trama::fields.radio-buttons' : 'trama::fields.radio';
    }

    public function viewData(FieldViewData $field): SelectFieldViewData
    {
        $data = parent::viewData($field);

        if ($data->options === [] && $this->optionsSource() === null) {
            throw new LogicException("The radio [{$this->name}] has no option. Write them with options(['value' => 'Label', ...]).");
        }

        return $data;
    }
}
