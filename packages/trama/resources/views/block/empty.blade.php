{{--
    What a block draws, in its own place, when it has nothing to show and its page says what to show then: the frame
    of the empty state inherited from Filament (inherited/README.md), as a block that failed draws it, with its title,
    its description and its icon. It asks nothing, and offers nothing to do.
--}}
@php /** @var \Trama\Screen\Table\EmptyStateViewData $data */ @endphp

<div class="trama-block-empty">
    <div class="fi-empty-state">
        <x-trama::state classes="fi-empty-state" :icon="$data->icon" :title="$data->title" :title-classes="$data->titleClasses" :description="$data->description" />
    </div>
</div>
