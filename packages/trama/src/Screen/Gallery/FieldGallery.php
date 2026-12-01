<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\View\View;
use Illuminate\Support\MessageBag;
use Livewire\Component;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\SortDirection;
use Trama\Screen\Table\TableRenderer;

/**
 * Holds the values of the fields and the sorting of the table shown in the gallery, and draws them.
 *
 * Internal, and temporary: it stands where the form block will be. The fields,
 * their view data and their views are the real ones.
 */
final class FieldGallery extends Component
{
    /** @var array<string, mixed> */
    public array $formData = [
        'name' => '',
        'email' => 'ada@example.com',
        'company' => '',
        'taxId' => '12.345',
        'reference' => 'ORD-2026-0042',
        'status' => null,
        'personType' => 'company',
        'country' => null,
        'plan' => 'team',
    ];

    /** The column the table of the gallery is sorted by, and in which direction. */
    public ?string $sortedBy = null;

    public bool $sortedDescending = false;

    private FieldFactory $field;

    private FieldRenderer $renderer;

    private ColumnFactory $column;

    private TableRenderer $tables;

    public function boot(FieldFactory $field, FieldRenderer $renderer, ColumnFactory $column, TableRenderer $tables): void
    {
        $this->field = $field;
        $this->renderer = $renderer;
        $this->column = $column;
        $this->tables = $tables;
    }

    /**
     * Sorts the table by a column. A second click on the same column turns the direction.
     */
    public function sortBy(string $column): void
    {
        $this->sortedDescending = $this->sortedBy === $column && ! $this->sortedDescending;
        $this->sortedBy = $column;
    }

    public function render(): View
    {
        // A fixed error, so the gallery always shows how an invalid field looks.
        $this->addError('formData.taxId', 'This tax number is already in use.');

        /** @var view-string $view */
        $view = 'trama::gallery.fields';

        $this->addError('formData.country', 'Choose the country of the customer.');

        return view($view, [
            'sections' => array_map(
                fn (array $cases): array => array_map($this->draw(...), $cases),
                $this->sections(),
            ),
            'tables' => $this->tables(),
            'formData' => $this->formData,
            'sorting' => ['by' => $this->sortedBy, 'descending' => $this->sortedDescending],
        ]);
    }

    /**
     * The fields of the gallery: a title for each kind, a description for each state.
     *
     * @return array<string, array<string, Field<object>>>
     */
    private function sections(): array
    {
        $plans = ['solo' => 'Solo', 'team' => 'Team', 'company' => 'Company'];

        return [
            'Text field' => $this->textFields(),
            'Select' => [
                'Nothing chosen' => $this->field->select('status')
                    ->options(['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived']),
                'With a value' => $this->field->select('personType')
                    ->options(['person' => 'Person', 'company' => 'Company'])
                    ->required(),
                'With an error and its own placeholder' => $this->field->select('country')
                    ->options(['br' => 'Brazil', 'pt' => 'Portugal', 'us' => 'United States'])
                    ->placeholder('Choose a country')
                    ->required(),
                'Disabled' => $this->field->select('plan')->options($plans)->disabled(),
            ],
        ];
    }

    /**
     * The tables of the gallery, drawn, by their description.
     *
     * @return array<string, View>
     */
    private function tables(): array
    {
        return [
            'With rows. The marked columns sort when their header is clicked' => $this->drawTable(
                $this->sortedCustomers(),
                new EmptyStateViewData(title: 'No records found.', description: null),
            ),
            'With no rows' => $this->drawTable([], new EmptyStateViewData(
                title: 'No customers yet',
                description: 'Customers you create will show up here.',
            )),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function drawTable(array $rows, EmptyStateViewData $emptyState): View
    {
        return $this->tables->render(
            columns: [
                $this->column->text('name')->sortable(),
                $this->column->text('email'),
                $this->column->text('billingAddress.city')->sortable(),
                $this->column->text('orders')->label('Orders placed')->sortable(),
            ],
            rows: $rows,
            sortedBy: $this->sortedBy,
            sortDirection: $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending,
            sortMethod: 'sortBy',
            emptyState: $emptyState,
        );
    }

    /**
     * The gallery sorts its own rows, standing where an API would.
     *
     * @return list<array<string, mixed>>
     */
    private function sortedCustomers(): array
    {
        $customers = [
            ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'billingAddress' => ['city' => 'London'], 'orders' => 12],
            ['id' => 2, 'name' => 'Grace Hopper', 'email' => 'grace@example.com', 'billingAddress' => ['city' => 'New York'], 'orders' => 7],
            ['id' => 3, 'name' => 'Alan Turing', 'email' => 'alan@example.com', 'billingAddress' => ['city' => 'Manchester'], 'orders' => 21],
            ['id' => 4, 'name' => 'Margaret Hamilton', 'email' => 'margaret@example.com', 'billingAddress' => ['city' => 'Boston'], 'orders' => 3],
        ];

        if ($this->sortedBy === null) {
            return $customers;
        }

        usort($customers, fn (array $a, array $b): int => data_get($a, $this->sortedBy) <=> data_get($b, $this->sortedBy));

        return $this->sortedDescending ? array_reverse($customers) : $customers;
    }

    /**
     * @return array<string, Field<object>>
     */
    private function textFields(): array
    {
        return [
            'Empty, with a label made from the name' => $this->field->text('name'),
            'With a value' => $this->field->text('email'),
            'Required, with its own label and a placeholder' => $this->field->text('company')
                ->label('Company name')
                ->placeholder('Acme Ltd')
                ->required(),
            'With an error' => $this->field->text('taxId')->required(),
            'Disabled' => $this->field->text('reference')->disabled(),
        ];
    }

    /**
     * @param  Field<object>  $field
     */
    private function draw(Field $field): View
    {
        $path = "formData.{$field->name}";
        $errorBag = $this->getErrorBag();

        return $this->renderer->render(
            field: $field,
            value: $this->formData[$field->name] ?? null,
            errors: $errorBag instanceof MessageBag
                ? array_values(array_filter($errorBag->get($path), is_string(...)))
                : [],
            path: $path,
        );
    }
}
