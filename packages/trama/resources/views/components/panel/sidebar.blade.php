{{--
    The sidebar of a panel. Ported from Filament's panels package (inherited/README.md).
    $data  Trama\Screen\Panel\PanelShellData
    $slot  the groups of the navigation (x-trama::panel.navigation-group)
    $footer  optional, Htmlable: what the plugins of the panel show at the foot of the sidebar, under the
             menu. It stays in view while the menu scrolls. When no plugin shows anything, nothing is written.
--}}
@props(['data', 'footer' => null])

@php
    $plugins = $footer?->toHtml() ?? '';
@endphp

<div
    x-data="filamentSidebar({
        hasTopNavigation: false,
        isSidebarCollapsibleOnDesktop: false,
        isSidebarFullyCollapsibleOnDesktop: false,
    })"
    x-cloak="-lg"
    x-bind:class="{ 'fi-sidebar-open': $store.sidebar.isOpen }"
    x-bind:inert="isHidden"
    x-effect="focusInitialNavigation()"
    x-on:keydown.tab="handleTab($event)"
    x-on:keydown.escape.document="handleEscape($event)"
    id="fi-main-sidebar"
    class="fi-sidebar fi-main-sidebar"
>
    <div class="fi-sidebar-header-ctn">
        <header class="fi-sidebar-header">
            <div class="fi-sidebar-header-logo-ctn">
                <x-trama::panel.logo :data="$data" />
            </div>
        </header>
    </div>

    <nav aria-label="{{ __('trama::layout.navigation') }}" class="fi-sidebar-nav">
        <ul class="fi-sidebar-nav-groups">{{ $slot }}</ul>
    </nav>

    @if ($plugins !== '')
        <div class="trama-sidebar-footer">{!! $plugins !!}</div>
    @endif
</div>
