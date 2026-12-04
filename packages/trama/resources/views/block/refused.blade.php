{{--
    What a block draws, in its own place, when a middleware of its page refused
    it: that the person has no access to it. It shows nothing of what the
    middleware answered.
--}}
@php
    use Trama\Inherited\Support\Icons\Heroicon;
@endphp

<div class="trama-block-refused" role="status">
    <x-trama-inherited::empty-state
        :heading="__('trama::layout.block.refused')"
        :icon="Heroicon::OutlinedLockClosed"
        icon-color="gray"
    />
</div>
