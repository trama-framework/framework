{{--
    What a block draws, in its own place, when the API it reads failed: the message the API wrote, or a generic one
    with the code to quote to support. Never the technical message. "Try again" asks again for this block alone. The
    frame is the empty state inherited from Filament (inherited/README.md), with an icon of Trama.
--}}
@php /** @var \Trama\Screen\Block\FailedBlockViewData $data */ @endphp

<div class="trama-block-failed" role="alert">
    <div class="fi-empty-state">
        <div class="fi-empty-state-content">
            <div class="fi-empty-state-icon-bg">
                {{ $data->icon }}
            </div>

            <div class="fi-empty-state-text-ctn">
                <h2 class="fi-empty-state-heading">{{ $data->message }}</h2>

                @if ($data->help !== null)
                    <p class="fi-empty-state-description">{{ $data->help }} <code class="trama-block-failed-code">{{ $data->code }}</code>.</p>
                @endif
            </div>

            <footer class="fi-empty-state-footer">
                <x-trama-inherited::button type="button" wire:click="$refresh" color="primary" class="trama-block-failed-retry">{{ $data->tryAgain }}</x-trama-inherited::button>
            </footer>
        </div>
    </div>
</div>
