{{--
    The update of one block, in the debug panel. It arrives with the answer of
    the block and is put at the foot of the page, from where it moves itself
    to the top of the list of the bar, right after the mark that list starts
    with, and tells the bar to count it. The bar keeps the last ones and takes
    the older ones out of the page, by the mark of what carried them.
--}}
@php /** @var \Trama\Screen\Debug\DebugEntryViewData $data */ @endphp

<template x-teleport.append="#trama-debug-newest" data-trama-debug-update>
    <div x-data x-init="$dispatch('trama-debug-update')" class="trama-debug-arrived">
        @include('trama::debug.entry', ['entry' => $data])
    </div>
</template>
