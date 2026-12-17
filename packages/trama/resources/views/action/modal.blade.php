{{--
    The modal of an action: a dialog of HTML, opened as a modal, so the page under it is out of reach and the focus
    stays inside. It asks its question, under it its message and its fields, and has the buttons to run the action and
    to cancel. Escape cancels. It is drawn while the action is asked, and gone when it is not: the focus then goes back
    to what opened it. Enter in a field of one line runs it, and the first field marked takes the focus after an answer.
--}}
@php /** @var \Trama\Screen\Action\ActionModalViewData $data */ @endphp

<dialog
    class="trama-dialog trama-action-modal"
    wire:ignore.self
    x-data="tramaDialog"
    x-on:cancel.prevent="$wire.closeAction()"
    aria-labelledby="{{ $data->id }}-heading"
    @if ($data->message !== null) aria-describedby="{{ $data->id }}-message" @endif
>
    <form
        class="trama-dialog-window"
        x-on:submit.prevent="$wire.confirmAction().then(() => $nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus()))"
    >
        <h2 id="{{ $data->id }}-heading" class="trama-dialog-heading">{{ $data->heading }}</h2>

        @if ($data->message !== null)
            <p id="{{ $data->id }}-message" class="trama-dialog-message">{{ $data->message }}</p>
        @endif

        @if ($data->fields !== [])
            <div class="trama-form-fields">
                @foreach ($data->fields as $field)
                    {{ $field }}
                @endforeach
            </div>
        @endif

        <div class="trama-dialog-actions">
            <x-trama-inherited::button type="submit" color="primary" class="trama-action-confirm">{{ $data->confirm }}</x-trama-inherited::button>
            <x-trama-inherited::button type="button" color="gray" x-on:click="$wire.closeAction()" class="trama-action-cancel">{{ $data->cancel }}</x-trama-inherited::button>
        </div>
    </form>
</dialog>
