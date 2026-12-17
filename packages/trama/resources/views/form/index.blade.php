{{--
    A form: its fields one under the other, and under them the buttons its page wrote. It draws no frame: a section is
    the box. It is a form of HTML: Enter in a field of one line submits it through its first submit, as a browser
    does, and in a text area writes a new line. A submit says which button it is by its place among the actions.
    After an answer that marked a field, the first field marked takes the focus.
    The skeleton of a form that loads apart is the same form, every field empty and disabled.
--}}
@php /** @var \Trama\Screen\Form\FormViewData $data */ @endphp

<div @class(['trama-form-block', 'trama-skeleton' => $data->loading !== null]) @if ($data->loading !== null) aria-busy="true" @endif>
    @if ($data->loading !== null)
        <x-trama::loading :loading="$data->loading" />
    @endif

    <form
        class="trama-form"
        data-trama-home="{{ $data->home }}"
        @if ($data->loading === null)
            x-data
            x-on:submit.prevent="$wire.submit(Number($event.submitter?.value ?? {{ $data->firstSubmit }})).then(() => $nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus()))"
        @else
            inert
        @endif
    >
        <div class="trama-form-fields">
            @foreach ($data->fields as $field)
                {{ $field }}
            @endforeach
        </div>

        <div class="trama-form-actions">
            @foreach ($data->actions as $action)
                @if ($action->submits)
                    <x-trama-inherited::button type="submit" :value="$action->index" :color="$action->first ? 'primary' : 'gray'" :disabled="$data->loading !== null" class="trama-form-submit">{{ $action->label }}</x-trama-inherited::button>
                @else
                    <x-trama-inherited::button type="button" color="gray" :disabled="$data->loading !== null" x-on:click="$dispatch('trama-leave', { back: true, home: $el.closest('form').dataset.tramaHome })" class="trama-form-cancel">{{ $action->label }}</x-trama-inherited::button>
                @endif
            @endforeach
        </div>
    </form>
</div>
