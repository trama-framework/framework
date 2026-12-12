{{--
    What a block draws, in its own place, when a middleware of its page refused
    it: that the person has no access to it. It shows nothing of what the
    middleware answered. The frame is the empty state inherited from Filament
    (inherited/README.md), with an icon of Trama.
--}}
@php /** @var \Trama\Screen\Block\RefusedBlockViewData $data */ @endphp

<div class="trama-block-refused" role="status">
    <div class="fi-empty-state">
        <x-trama::state classes="fi-empty-state" :icon="$data->icon" :title="__('trama::layout.block.refused')" />
    </div>
</div>
