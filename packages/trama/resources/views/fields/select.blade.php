{{--
    A choice of one option from a fixed list.
    Ported from the select of Filament's forms package (inherited/README.md). The
    control itself is drawn by the inherited Select class, which resources/js/select.js
    connects to the field. What Trama says of its list (that it shows the first ones) is in the tooltip of its (i).
--}}
@php /** @var \Trama\Screen\Form\SelectFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field" :note="$data->note">
    <x-trama-inherited::input.wrapper
        :disabled="$data->field->disabled"
        :valid="$data->field->errors === []"
        :prefix="$data->field->prefix"
        :suffix="$data->field->suffix"
        @class(['fi-fo-select', 'trama-has-hint-inside' => $data->field->labelInside && ($data->field->hint !== null || $data->note !== null)])
    >
        <div
            wire:ignore
            wire:key="{{ $data->field->name }}.{{ $data->field->disabled ? 'disabled' : 'enabled' }}"
            x-data="tramaSelect({
                id: @js($data->field->name),
                value: {{ $data->field->binding->writeAlpineVariable() }},
                options: @js($data->options),
                selectedLabel: @js($data->selectedLabel),
                disabled: @js($data->field->disabled),
                accessibility: @js([
                    'aria-required' => $data->field->required && ! $data->field->disabled ? 'true' : null,
                    'aria-invalid' => $data->field->errors !== [] ? 'true' : null,
                    'aria-describedby' => $data->field->errors !== [] ? "{$data->field->name}-error" : null,
                ]),
                searchable: @js($data->searchable),
                texts: @js([
                    'placeholder' => $data->placeholder,
                    'clear' => $data->clearLabel,
                    'noOptions' => $data->noOptionsMessage,
                    'searchPrompt' => $data->searchPrompt,
                    'noSearchResults' => $data->noSearchResultsMessage,
                ]),
            })"
            class="fi-select-input"
        >
            <div x-ref="select"></div>
        </div>

        @if ($data->field->labelInside)
            <x-trama::fields.hint :field="$data->field" :note="$data->note" />
        @endif
    </x-trama-inherited::input.wrapper>
</x-trama::fields.wrapper>
