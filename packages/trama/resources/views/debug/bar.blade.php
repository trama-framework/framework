{{--
    The debug panel: a bar at the foot of the page, closed until it is clicked.
    Above the bar, when open, the list of what happened, the newest first:
    each update of a block, which arrives later and puts itself at the top
    (update.blade.php), then the page, then what led to it. The open panel has a height and scrolls inside. The
    bar at its top is dragged to change that height, and holds its buttons,
    which are icons only. It is closed by its button, by the bar, or with
    Escape. Its texts are in English only: it is a tool for whoever builds
    the panel.
--}}
@php /** @var \Trama\Screen\Debug\DebugBarViewData $data */ @endphp

<div
    x-data="tramaDebugBar({{ $data->keptUpdates }})"
    x-on:trama-debug-update.window="arrived($event)"
    x-on:keydown.escape.window="closeWithTheKeyboard()"
    x-bind:class="{ 'trama-debug-open': open }"
    class="trama-debug"
>
    <div x-cloak x-show="open" id="trama-debug-panel" class="trama-debug-panel">
        <div
            x-on:pointerdown="dragStarted($event)"
            x-on:pointermove="dragged($event)"
            x-on:pointerup="dragEnded($event)"
            x-on:pointercancel="dragEnded($event)"
            x-on:dblclick="heightAsItStarts($event)"
            class="trama-debug-panel-head"
        >
            <div
                x-ref="handle"
                x-on:keydown.up.prevent="taller()"
                x-on:keydown.down.prevent="shorter()"
                x-bind:aria-valuenow="height"
                x-bind:aria-valuemin="lowest()"
                x-bind:aria-valuetext="height + '% of the window'"
                role="separator"
                aria-orientation="horizontal"
                aria-valuemax="90"
                aria-controls="trama-debug-entries"
                aria-label="Height of the debug panel. Drag it, or use the up and down arrows."
                title="Drag to change the height. Double click to put it back."
                tabindex="0"
                class="trama-debug-handle"
            ></div>

            <div class="trama-debug-buttons">
                <button
                    x-on:click="foldOrUnfold()"
                    x-bind:aria-label="folded ? 'Unfold every entry' : 'Fold every entry'"
                    x-bind:title="folded ? 'Unfold every entry' : 'Fold every entry'"
                    type="button"
                    aria-label="Fold every entry"
                    title="Fold every entry"
                    class="trama-debug-button trama-debug-fold"
                >
                    <span x-show="! folded">{{ $data->foldIcon }}</span>
                    <span x-cloak x-show="folded">{{ $data->unfoldIcon }}</span>
                </button>

                <span class="trama-debug-separator" aria-hidden="true"></span>

                <button x-on:click="close()" type="button" aria-label="Close the debug panel" title="Close the debug panel" class="trama-debug-button trama-debug-close">
                    {{ $data->closeIcon }}
                </button>
            </div>
        </div>

        {{-- The newest first: each update of a block is put right after the mark, above the page and what led to it. --}}
        <div x-ref="entries" x-on:toggle.capture="foldedOrNot()" id="trama-debug-entries" class="trama-debug-entries">
            <div id="trama-debug-newest" hidden></div>

            @include('trama::debug.entry', ['entry' => $data->entry])

            <p
                x-cloak
                x-show="left > 0"
                x-text="(left === 1 ? '1 older block update' : left + ' older block updates') + ' left the page. The last {{ $data->keptUpdates }} are kept.'"
                class="trama-debug-left"
            ></p>
        </div>
    </div>

    {{-- The bar takes the pointer only: the Debug button is the one control that says open and closed. --}}
    <div x-on:click="barClicked($event)" class="trama-debug-bar">
        <button
            x-cloak
            x-ref="toggle"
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
