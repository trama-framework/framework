<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Trama\Texts;

/**
 * A choice of one option from a list: a fixed one, written in the code, or
 * one a source answers when the screen is built.
 *
 * @extends Field<SelectFieldViewData>
 */
class SelectField extends Field
{
    /** @var array<string, string> */
    private array $options = [];

    private ?string $placeholder = null;

    private ?string $selected = null;

    private bool $optionsWritten = false;

    private ?SelectOptionsFrom $optionsFrom = null;

    private bool $searchable = false;

    private bool $selectedFirst = false;

    /** What is said under the control about its list: that it shows the first ones, or that it could not be read. */
    private ?string $note = null;

    private bool $optionsWereRead = false;

    /**
     * The options, as value => label, in the order they are shown.
     *
     * @param  array<string, string>  $options
     */
    public function options(array $options): static
    {
        return clone ($this, ['options' => $options, 'optionsWritten' => true]);
    }

    /**
     * For a filter of a table: the options are the records a source answers
     * when the screen is built, the first page of it, as many as its API
     * answers in one page. Each record is one option: $value and $label are
     * the names of two of its properties. Another text for the label is a
     * computed property of the model, named here as any other.
     *
     * @param  class-string  $sourceClass
     */
    public function optionsFrom(string $sourceClass, string $value, string $label): static
    {
        return clone ($this, ['optionsFrom' => new SelectOptionsFrom($sourceClass, $value, $label)]);
    }

    /**
     * Gives the list a text that narrows it as the person types. It searches
     * the options the select already has, in the browser, and asks nothing
     * of the API.
     */
    public function searchable(): static
    {
        return clone ($this, ['searchable' => true]);
    }

    /**
     * For a filter of a table: the first option comes chosen when the screen
     * opens, as selected() does for an option written in the code. With a
     * list that came empty, nothing is chosen.
     */
    public function selectedFirst(): static
    {
        return clone ($this, ['selectedFirst' => true]);
    }

    /**
     * What the field shows while nothing is chosen.
     */
    public function placeholder(string $placeholder): static
    {
        return clone ($this, ['placeholder' => $placeholder]);
    }

    /**
     * For a filter of a table: the option that is already chosen when the
     * screen opens. It is not a default: the person clears it as any other
     * filter, and the list then shows everything. The value is one of the
     * options.
     */
    public function selected(string $value): static
    {
        return clone ($this, ['selected' => $value]);
    }

    /**
     * The option that comes selected when this select is a filter, or null
     * when none does: the one written with selected(), when it is one of the
     * options, or the first one, with selectedFirst().
     */
    final public function resolvedSelected(): ?string
    {
        if ($this->selectedFirst) {
            $first = array_key_first($this->options);

            return $first === null ? null : (string) $first;
        }

        // An option written in the code is refused when it is not in a list written in the code. In a list a
        // source answered it may not be: then nothing comes selected.
        return $this->selected !== null && $this->offers($this->selected) ? $this->selected : null;
    }

    /**
     * The option written with selected(), as it was written, or null.
     *
     * @internal
     */
    final public function writtenSelected(): ?string
    {
        return $this->selected;
    }

    /**
     * Whether selectedFirst() was written.
     *
     * @internal
     */
    final public function isSelectedFirst(): bool
    {
        return $this->selectedFirst;
    }

    /**
     * Whether options() was written, even with an empty list.
     *
     * @internal
     */
    final public function hasWrittenOptions(): bool
    {
        return $this->optionsWritten;
    }

    /**
     * The source the options come from, or null for a list written in the code.
     *
     * @internal
     */
    final public function optionsSource(): ?SelectOptionsFrom
    {
        return $this->optionsFrom;
    }

    /**
     * The options a source answered for this request, and what is said
     * under the control about them.
     *
     * @internal Set by Trama, which reads the source.
     *
     * @param  array<string, string>  $options
     * @param  ?string  $note  that the list shows the first ones, or that it could not be read, or null
     */
    final public function optionsRead(array $options, ?string $note): void
    {
        $this->options = $options;
        $this->note = $note;
        $this->optionsWereRead = true;
    }

    /**
     * Whether the options of a source were read for this request.
     *
     * @internal
     */
    final public function areOptionsRead(): bool
    {
        return $this->optionsWereRead;
    }

    /** Whether a value is one of the options. */
    final public function offers(string $value): bool
    {
        return array_key_exists($value, $this->options);
    }

    /**
     * A prefix and a suffix stand inside the box of the field.
     *
     * @internal
     */
    public function drawsAffixes(): bool
    {
        return true;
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
            searchable: $this->searchable,
            searchPrompt: self::text('search_prompt'),
            noSearchResultsMessage: self::text('no_search_results'),
            note: $this->note,
        );
    }

    private static function text(string $key): string
    {
        return Texts::of("trama::fields.select.{$key}");
    }
}
