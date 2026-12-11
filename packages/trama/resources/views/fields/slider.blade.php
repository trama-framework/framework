{{--
    A number chosen by sliding, between a least and a most, in steps: the slider of the browser, in the colour of the
    panel, and the number chosen beside it.
--}}
@php /** @var \Trama\Screen\Form\SliderFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    <div class="trama-slider">
        <input
            type="range"
            id="{{ $data->field->name }}"
            min="{{ $data->min }}"
            max="{{ $data->max }}"
            step="{{ $data->step }}"
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        />
        <output for="{{ $data->field->name }}" class="trama-slider-value" x-data x-text="$el.previousElementSibling.value">{{ is_scalar($data->field->value) ? $data->field->value : '' }}</output>
    </div>
</x-trama::fields.wrapper>
