{{--
    What a block draws, in its own place, when the API it reads failed: the message the API wrote, or a generic one
    with the code to quote to support. Never the technical message. "Try again" asks again for this block alone, or,
    for a block of a shared reference, for every block of it. The
    frame is the empty state inherited from Filament (inherited/README.md), with an icon of Trama.
--}}
@php
    use Illuminate\Support\HtmlString;
    use Illuminate\Support\Js;
    /** @var \Trama\Screen\Block\FailedBlockViewData $data */

    // What to quote to support, after the help: escaped, and the code in a code tag.
    $help = $data->help === null ? null : new HtmlString(e($data->help).' <code class="trama-block-failed-code">'.e($data->code).'</code>.');
@endphp

<div class="trama-block-failed" role="alert">
    <div class="fi-empty-state">
        <x-trama::state classes="fi-empty-state" :icon="$data->icon" :title="$data->message" :description="$help">
            <footer class="fi-empty-state-footer">
                @if ($data->referenceEvent === null)
                    <x-trama-inherited::button type="button" wire:click="$refresh" color="primary" class="trama-block-failed-retry">{{ $data->tryAgain }}</x-trama-inherited::button>
                @else
                    {{-- A block of a shared reference: every block of it asks again, together. --}}
                    <x-trama-inherited::button type="button" x-on:click="Livewire.dispatch({{ Js::from($data->referenceEvent) }})" color="primary" class="trama-block-failed-retry">{{ $data->tryAgain }}</x-trama-inherited::button>
                @endif
            </footer>
        </x-trama::state>
    </div>
</div>
