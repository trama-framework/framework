{{--
    What surrounds the control of every field: its label, its (i), and its errors.
    Ported from the field wrapper of Filament's forms package (inherited/README.md).

    $field  Trama\Screen\Form\FieldViewData
    $note   optional: what Trama says of the field, in the tooltip of its (i)
--}}
@props(['field', 'note' => null])

<div data-field-wrapper @class(['fi-fo-field', 'trama-label-inside' => $field->labelInside])>
    {{-- With the label inside the box, it is still the label of the control for a screen reader. --}}
    <div @class(['fi-fo-field-label-col', 'fi-sr-only' => $field->labelInside])>
        <div class="fi-fo-field-label-ctn">
            <label for="{{ $field->name }}" class="fi-fo-field-label">
                @include('trama::field.label-content', ['field' => $field])
            </label>

            @unless ($field->labelInside)
                <x-trama::fields.hint :field="$field" :note="$note" />
            @endunless
        </div>
    </div>

    <div class="fi-fo-field-content-col">
        {{ $slot }}

        @includeWhen($field->errors !== [], 'trama::field.errors', ['field' => $field])
    </div>
</div>
