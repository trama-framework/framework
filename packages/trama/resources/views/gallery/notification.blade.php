{{--
    A notification of a story of the gallery. It is the notification of the panel itself, over the page: this sends
    the event a form sends, once when the story opens and again with the button. The gallery keeps the ones that would
    leave by themselves, so they stay to be looked at.
--}}
@php
    use Illuminate\Support\Js;
    /** @var \Trama\Screen\Gallery\GalleryNotificationViewData $data */
@endphp

<div x-data x-init="$nextTick(() => $dispatch('trama-notify', {{ Js::from($data->payload) }}))" wire:ignore>
    <x-trama-inherited::button type="button" color="gray" x-on:click="$dispatch('trama-notify', {{ Js::from($data->payload) }})">Show "{{ $data->text }}"</x-trama-inherited::button>
</div>
