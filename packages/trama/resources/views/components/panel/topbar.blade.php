{{--
    The top bar of a panel. Ported from Filament's panels package (inherited/README.md).

    $data           Trama\Screen\Panel\PanelShellData
    $hasNavigation  whether the panel has a sidebar to open and close
--}}
@props(['data', 'hasNavigation' => false])

@php
    use Trama\Inherited\Support\Icons\Heroicon;
@endphp

<div
    x-data="filamentSidebarBackground"
    x-bind:inert="$store.sidebar.isOpenMobile && ! hasOpenModal"
    class="fi-topbar-ctn"
>
    <nav aria-label="{{ __('trama::layout.topbar') }}" class="fi-topbar">
        @if ($hasNavigation)
        <x-trama-inherited::icon-button
            color="gray"
            :icon="Heroicon::OutlinedBars3"
            icon-size="lg"
            :label="__('trama::layout.sidebar.open')"
            x-cloak
            x-data="{}"
            aria-controls="fi-main-sidebar"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            x-on:click="$store.sidebar.open($event.currentTarget)"
            x-show="! $store.sidebar.isOpen"
            class="fi-topbar-open-sidebar-btn"
        />

        <x-trama-inherited::icon-button
            color="gray"
            :icon="Heroicon::OutlinedXMark"
            icon-size="lg"
            :label="__('trama::layout.sidebar.close')"
            x-cloak
            x-data="{}"
            aria-controls="fi-main-sidebar"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            x-on:click="$store.sidebar.close()"
            x-show="$store.sidebar.isOpen"
            class="fi-topbar-close-sidebar-btn"
        />
        @endif

        <div class="fi-topbar-start">
            <x-trama::panel.logo :data="$data" />
        </div>

        <div class="fi-topbar-end">
            @if ($data->hasThemeSwitcher())
                <x-trama::panel.theme-switcher :data="$data" />
            @endif

            @if ($data->logoutUrl !== null)
                <x-trama::panel.user-menu :data="$data" />
            @endif
        </div>
    </nav>
</div>
