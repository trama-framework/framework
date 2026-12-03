{{--
    The shell of a panel: the document, the top bar, the sidebar and the place of the page.
    Ported from the layout views of Filament's panels package (inherited/README.md).

    $data        Trama\Screen\Panel\PanelShellData
    $navigation  optional slot: the groups of the sidebar. Without it the panel has no sidebar,
                 and the page takes the whole width.
--}}
@props(['data', 'navigation' => null])

@php
    $hasNavigation = $navigation !== null;
@endphp

<x-trama::panel.document :data="$data" @class(['fi-body-has-navigation' => $hasNavigation, 'fi-body-has-topbar'])>
    <a
        x-data="{}"
        x-bind:inert="$store.sidebar.isOpenMobile"
        href="#fi-main-content"
        class="fi-skip-link fi-sr-only"
    >
        {{ __('trama::layout.skip_to_content') }}
    </a>

    <x-trama::panel.topbar :data="$data" :has-navigation="$hasNavigation" />

    <div class="fi-layout">
        @if ($hasNavigation)
            <div
                x-cloak
                x-data="{}"
                x-on:click="$store.sidebar.close()"
                x-show="$store.sidebar.isOpen"
                x-transition.opacity.300ms
                class="fi-sidebar-close-overlay"
            ></div>

            <x-trama::panel.sidebar :data="$data">{{ $navigation }}</x-trama::panel.sidebar>
        @endif

        <div
            x-data="filamentSidebarBackground"
            x-bind:inert="$store.sidebar.isOpenMobile && ! hasOpenModal"
            x-bind:style="'display: flex; opacity:1;'"
            class="fi-main-ctn"
        >
            <main id="fi-main-content" tabindex="-1" class="fi-main fi-width-7xl">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-trama::panel.document>
