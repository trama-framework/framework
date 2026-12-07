<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldBinding;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldViewData;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SelectFieldViewData;
use Trama\Screen\Form\SelectOption;
use Trama\Screen\Form\TextField;

/**
 * The filters of a table: which fields may be one, the value each has, and
 * how they are written in the address of the page and drawn above the table.
 *
 * The default of every filter is the blank, the empty text. A value is
 * whatever a stranger typed, on the screen or in the address, until it has
 * gone through its field: a text is trimmed and cut, and a select takes only
 * one of its options. What is not a value of its field is left out, as if it
 * had not come.
 *
 * @internal
 */
final readonly class TableFilters
{
    /** The name the filters of a table are grouped under in an address. */
    public const string NAME = 'filter';

    /** The event that tells the page the value each filter of a table has now. */
    public const string EVENT = 'trama-table-filters';

    /** The longest text a filter takes, after it is trimmed. */
    private const int LONGEST = 200;

    public function __construct(
        private Factory $view,
        private Translator $translator,
    ) {}

    /**
     * The filters a table declares. A filter is a text or a select with a
     * fixed list: anything else is refused here, with the table and the
     * field named, and so are two filters of the same name and an option
     * that comes selected and is not one of the options.
     *
     * @return list<TextField|SelectField>
     */
    public function of(Table $table): array
    {
        $filters = [];
        $names = [];

        foreach ($this->written($table) as $filter) {
            if (! $filter instanceof TextField && ! $filter instanceof SelectField) {
                $what = $filter instanceof Field ? "the field [{$filter->name}], a [".$filter::class.']' : 'a ['.get_debug_type($filter).']';

                throw new LogicException('The table ['.$table::class."] lists {$what} in filters(). A filter is a text or a select with a fixed list: a TextField, a SelectField, or a class that extends one of them.");
            }

            if (in_array($filter->name, $names, true)) {
                throw new LogicException('The table ['.$table::class."] lists two filters named [{$filter->name}] in filters(). Each filter has a name of its own.");
            }

            $selected = $filter instanceof SelectField ? $filter->resolvedSelected() : null;

            if ($filter instanceof SelectField && $selected !== null && ! $filter->offers($selected)) {
                throw new LogicException('The table ['.$table::class."] says [{$selected}] comes selected in the filter [{$filter->name}], and that is not one of its options.");
            }

            $names[] = $filter->name;
            $filters[] = $filter;
        }

        return $filters;
    }

    /**
     * What a table wrote in filters(), taken as anything: the signature asks
     * for fields, and a project may still answer something else.
     *
     * @return array<array-key, mixed>
     */
    private function written(Table $table): array
    {
        return $table->filters(new FieldFactory);
    }

    /**
     * The value of each filter when the screen opens, or when the person
     * goes back or forward: what the address says, each value through its
     * field. A filter the address does not have is blank, but for a select
     * with an option that comes selected: for it, absent means that option,
     * and present and empty means the blank.
     *
     * @param  list<TextField|SelectField>  $filters
     * @param  mixed  $given  what the address has under the name of the filters
     * @return array<string, string>
     */
    public function fromTheAddress(array $filters, mixed $given): array
    {
        $values = [];

        foreach ($filters as $filter) {
            $values[$filter->name] = $this->valueOf($filter, $this->given($given, $filter->name))
                ?? ($filter instanceof SelectField ? ($filter->resolvedSelected() ?? '') : '');
        }

        return $values;
    }

    /**
     * The value of each filter as the person applied them. What did not
     * come, or is not a value of its field, is the blank.
     *
     * @param  list<TextField|SelectField>  $filters
     * @param  mixed  $given  what the browser sent
     * @return array<string, string>
     */
    public function fromThePerson(array $filters, mixed $given): array
    {
        $values = [];

        foreach ($filters as $filter) {
            $values[$filter->name] = $this->valueOf($filter, $this->given($given, $filter->name)) ?? '';
        }

        return $values;
    }

    /**
     * Every filter at the blank.
     *
     * @param  list<TextField|SelectField>  $filters
     * @return array<string, string>
     */
    public function blank(array $filters): array
    {
        return array_fill_keys(array_map(static fn (Field $filter): string => $filter->name, $filters), '');
    }

    /**
     * The values kept by a block between two requests, as they are now:
     * each filter the table still declares, with the value it had when that
     * is still a value of its field, and the blank otherwise.
     *
     * @param  list<TextField|SelectField>  $filters
     * @param  array<array-key, mixed>  $kept
     * @return array<string, string>
     */
    public function kept(array $filters, array $kept): array
    {
        return $this->fromThePerson($filters, $kept);
    }

    /**
     * What travels to the source: each filter that is not blank, under its own name.
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    public function used(array $values): array
    {
        return array_filter($values, static fn (string $value): bool => $value !== '');
    }

    /**
     * What the address has to say for the filters of a table, under the
     * names of that table. A blank filter is taken out of the address, but
     * for a select with an option that comes selected: its blank is written,
     * present and empty, so that a list that was cleared stays cleared.
     *
     * @param  list<TextField|SelectField>  $filters
     * @param  array<string, string>  $values
     * @return array<string, ?string>
     */
    public function address(array $filters, array $values, string $prefix): array
    {
        $address = [];

        foreach ($filters as $filter) {
            $value = $values[$filter->name] ?? '';
            $comesSelected = $filter instanceof SelectField && $filter->resolvedSelected() !== null;

            $address[$prefix.self::NAME.'['.$filter->name.']'] = $value !== '' || $comesSelected ? $value : null;
        }

        return $address;
    }

    /**
     * The row of filters, for the view of the table, or null for a table
     * that declares none.
     *
     * @param  list<TextField|SelectField>  $filters
     * @param  array<string, string>  $values
     * @param  string  $key  what tells this row from another one of the same page
     * @param  list<string>  $applyArguments  what the method that applies is called with before the values
     */
    public function viewData(array $filters, array $values, string $key, string $applyMethod, array $applyArguments, ServerCall $clear): ?TableFiltersViewData
    {
        if ($filters === []) {
            return null;
        }

        return new TableFiltersViewData(
            key: $key,
            fields: array_map(fn (Field $filter): HtmlString => $this->drawn($filter, $values[$filter->name] ?? '', $key), $filters),
            values: $values,
            applyMethod: $applyMethod,
            applyArguments: $applyArguments,
            applyLabel: $this->text('filters.apply'),
            // There is something to clear when a filter is not blank, wherever its value came from.
            clear: $this->used($values) === [] ? null : $clear,
            clearLabel: $this->text('filters.clear'),
        );
    }

    /**
     * What an empty list shows because of its filters: a fixed message, and
     * a button that clears them.
     */
    public function noResults(ServerCall $clear): EmptyStateViewData
    {
        return new EmptyStateViewData(
            title: $this->text('no_results.title'),
            description: $this->text('no_results.description'),
            clear: $clear,
            clearLabel: $this->text('no_results.clear'),
        );
    }

    /**
     * What came for one filter, or null when nothing came for it. A name
     * that is present and empty came with the blank: an application may
     * turn an empty text of a request into null before it gets here, as
     * Laravel does by default, and present still means present.
     */
    private function given(mixed $given, string $name): mixed
    {
        if (! is_array($given) || ! array_key_exists($name, $given)) {
            return null;
        }

        return $given[$name] ?? '';
    }

    /**
     * A value as its field takes it, or null when it is not one: then it is
     * left out. The blank, "", is a value.
     */
    private function valueOf(TextField|SelectField $filter, mixed $given): ?string
    {
        if (! is_string($given)) {
            return null;
        }

        if ($filter instanceof SelectField) {
            return $given === '' || $filter->offers($given) ? $given : null;
        }

        return mb_substr(trim($given), 0, self::LONGEST);
    }

    /**
     * A filter drawn by the view of its field, the same a form uses, with
     * its value bound to the page. A select gets one more option at the top,
     * the blank: this filter is not used.
     */
    private function drawn(TextField|SelectField $filter, string $value, string $key): HtmlString
    {
        $data = $filter->viewData(new FieldViewData(
            // The name is what the view writes as the id of its control: one of its own on a page with several tables.
            name: "{$key}filter-{$filter->name}",
            label: $filter->resolvedLabel(),
            value: $value,
            required: false,
            disabled: false,
            errors: [],
            binding: new FieldBinding($filter->name, onThePage: true),
        ));

        if ($data instanceof SelectFieldViewData) {
            $any = $this->text('filters.any');

            $data = new SelectFieldViewData(
                field: $data->field,
                options: [new SelectOption('', $any), ...$data->options],
                selectedLabel: $value === '' ? $any : $data->selectedLabel,
                placeholder: $any,
                clearLabel: $data->clearLabel,
                noOptionsMessage: $data->noOptionsMessage,
            );
        }

        /** @var view-string $view The analyser does not see the views of a package or of a project. */
        $view = $filter->resolvedView();

        return new HtmlString($this->view->make($view, ['data' => $data])->render());
    }

    private function text(string $key): string
    {
        $text = $this->translator->get("trama::table.{$key}");

        return is_string($text) ? $text : $key;
    }
}
