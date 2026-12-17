{{--
    Tabs: a list of tabs over the panel of each, one panel open at a time. Drawn with the first tab open, or the one
    $tabs->open says, so it is right before its script runs. The roles and the keys are the ones of the pattern of
    tabs of the web: the tabs are one stop of the key Tab, the one chosen; the arrows move the focus between them,
    Home and End to the first and the last, and Enter or Space opens the one in focus, which a button does by itself.
    The tabs are not opened by focus alone: opening one may load its blocks. A closed panel is hidden, so what it
    holds is not seen, and a block there loads when its tab is opened. Opening a tab sends trama-tab-opened on its panel,
    which what the panel holds may listen to, as the preview of a field of Markdown does.
    A tab holds what a page places: blocks, pieces, organisers, or a field drawn already.

    $tabs  TabsViewData
--}}
@php /** @var \Trama\Screen\Page\TabsViewData $tabs */ @endphp

<div
    class="trama-tabs{{ $tabs->classes === '' ? '' : ' '.$tabs->classes }}"
    x-data="tramaTabs({{ $tabs->open }})"
    @if ($tabs->key !== null) wire:key="{{ $tabs->key }}" @endif
>
    <div class="fi-tabs" role="tablist" x-on:keydown="move($event)">
        @foreach ($tabs->labels as $index => $label)
            <button
                type="button"
                role="tab"
                id="{{ $tabs->id }}-tab-{{ $index }}"
                aria-controls="{{ $tabs->id }}-panel-{{ $index }}"
                aria-selected="{{ $index === $tabs->open ? 'true' : 'false' }}"
                tabindex="{{ $index === $tabs->open ? '0' : '-1' }}"
                @class(['fi-tabs-item', 'trama-tabs-item', 'fi-active' => $index === $tabs->open])
                x-bind:aria-selected="open === {{ $index }} ? 'true' : 'false'"
                x-bind:tabindex="open === {{ $index }} ? 0 : -1"
                x-bind:class="{ 'fi-active': open === {{ $index }} }"
                x-on:click="choose({{ $index }})"
            >
                <span class="fi-tabs-item-label">{{ $label }}</span>
            </button>
        @endforeach
    </div>

    @foreach ($tabs->contents as $index => $content)
        <div
            class="trama-tabs-panel"
            role="tabpanel"
            id="{{ $tabs->id }}-panel-{{ $index }}"
            aria-labelledby="{{ $tabs->id }}-tab-{{ $index }}"
            tabindex="0"
            @if ($index !== $tabs->open) hidden @endif
            x-bind:hidden="open !== {{ $index }}"
        >
            @include('trama::page.blocks', ['blocks' => $content])
        </div>
    @endforeach
</div>
