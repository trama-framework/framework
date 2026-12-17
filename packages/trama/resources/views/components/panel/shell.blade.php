{{--
    The shell of a panel: the document, the top bar, the sidebar and the place of the page.
    Ported from the layout views of Filament's panels package (inherited/README.md).

    $data        Trama\Screen\Panel\PanelShellData
    $menu        optional, Trama\Screen\Menu\MenuViewData: the menu of the panel, drawn in the sidebar.
    $navigation  optional slot: the groups of the sidebar, for a page that has a navigation of its own.
                 Without a menu and without it the panel has no sidebar, and the page takes the whole width.
    $footer      optional, Htmlable: what the plugins of the panel show at the foot of the page. It is
                 written last, after the page and its blocks did their work.
    $sidebarFooter  optional, Htmlable: what the plugins of the panel show at the foot of the sidebar. It is
                 written with the sidebar, which is also after the page and its blocks did their work. A
                 screen with no sidebar never draws it.
    $over        optional slot: where a page opened over this one stands, outside the place of the page.
--}}
@props(['data', 'menu' => null, 'navigation' => null, 'footer' => null, 'sidebarFooter' => null, 'over' => null])

@php
    $hasNavigation = $navigation !== null || $menu !== null;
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

            <x-trama::panel.sidebar :data="$data" :footer="$sidebarFooter">
                @if ($navigation !== null)
                    {{ $navigation }}
                @else
                    <x-trama::panel.menu :menu="$menu" />
                @endif
            </x-trama::panel.sidebar>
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

    <x-trama::panel.notifications />

    {{ $over }}

    @if ($footer !== null)
        {{-- A root of Alpine, so that what arrives later for the update of a block comes alive where it is put. --}}
        <div x-data class="trama-plugin-footers">{{ $footer }}</div>
    @endif
</x-trama::panel.document>
