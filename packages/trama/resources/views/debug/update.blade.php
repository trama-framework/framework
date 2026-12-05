{{--
    The update of one block, in the debug panel. It arrives with the answer of
    the block and is put at the foot of the page, from where it moves itself
    into the list of the bar and tells the bar to count it.
--}}
@php /** @var \Trama\Screen\Debug\DebugEntryViewData $data */ @endphp

<template x-teleport="#trama-debug-entries">
    <div x-data x-init="$dispatch('trama-debug-update')" class="trama-debug-arrived">
        @include('trama::debug.entry', ['entry' => $data, 'open' => false])
    </div>
</template>
