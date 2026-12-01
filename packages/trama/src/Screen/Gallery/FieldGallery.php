<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\View\View;
use Illuminate\Support\MessageBag;
use Livewire\Component;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;

/**
 * Holds the values of the fields shown in the gallery, and draws them.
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

    private FieldFactory $field;

    private FieldRenderer $renderer;

    public function boot(FieldFactory $field, FieldRenderer $renderer): void
    {
        $this->field = $field;
        $this->renderer = $renderer;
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
            'formData' => $this->formData,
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
