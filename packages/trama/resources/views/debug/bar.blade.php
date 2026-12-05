{{--
    The debug panel: a bar at the foot of the page, closed until it is clicked.
    Above the bar, when open, the entry of the page and one more for each
    update of a block, which arrive later and are put in the list by themselves
    (update.blade.php). Its texts are in English only: it is a tool for whoever
    builds the panel.
--}}
@php /** @var \Trama\Screen\Debug\DebugBarViewData $data */ @endphp

<div
    x-data="{ open: false, updates: 0 }"
    x-on:trama-debug-update.window="updates++"
    x-bind:class="{ 'trama-debug-open': open }"
    class="trama-debug"
>
    <div x-cloak x-show="open" id="trama-debug-panel" class="trama-debug-panel">
        <div id="trama-debug-entries" class="trama-debug-entries">
            @include('trama::debug.entry', ['entry' => $data->entry, 'open' => true])
        </div>
    </div>

    <div class="trama-debug-bar">
        <button
            x-cloak
            x-on:click="open = ! open"
            x-bind:aria-expanded="open.toString()"
            type="button"
            aria-controls="trama-debug-panel"
            class="trama-debug-toggle"
        >
            {{ $data->icon }}
            <span>Debug</span>
            <span class="trama-debug-chevron">{{ $data->openIcon }}</span>
        </button>

        <span class="trama-debug-bar-title">{{ $data->entry->title }}</span>
        <span class="trama-debug-bar-summary">{{ $data->entry->summary }}</span>

        <span
            x-cloak
            x-show="updates > 0"
            x-text="updates === 1 ? '1 block update' : updates + ' block updates'"
            class="trama-debug-bar-summary"
        ></span>

        @if ($data->entry->ledHere !== [])
            <span class="trama-debug-bar-led">Led here by a redirect</span>
        @endif

        @if ($data->galleryUrl !== null)
            <a href="{{ $data->galleryUrl }}" class="trama-debug-gallery">Gallery</a>
        @endif
    </div>
</div>
