{{--
    What a block draws, in its own place, when it has nothing to show and its page says what to show then: the frame
    of the empty state inherited from Filament (inherited/README.md), as a block that failed draws it, with its title,
    its description and its icon. It asks nothing, and offers nothing to do.
--}}
@php /** @var \Trama\Screen\Table\EmptyStateViewData $data */ @endphp

<div class="trama-block-empty">
    <div class="fi-empty-state">
        <div class="fi-empty-state-content">
            @if ($data->icon !== null)
                <div class="fi-empty-state-icon-bg">
                    {{ $data->icon }}
                </div>
            @endif

            <div class="fi-empty-state-text-ctn">
                <h2 class="fi-empty-state-heading{{ $data->titleClasses === '' ? '' : ' '.$data->titleClasses }}">{{ $data->title }}</h2>

                @if ($data->description !== null)
                    <p class="fi-empty-state-description">{{ $data->description }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
