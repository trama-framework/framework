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

        return view($view, [
            'cases' => array_map($this->draw(...), $this->cases()),
            'formData' => $this->formData,
        ]);
    }

    /**
     * @return array<string, Field<object>>
     */
    private function cases(): array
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
