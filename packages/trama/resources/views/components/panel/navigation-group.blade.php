{{--
    One group of the sidebar: a label and its items. A click on the label folds
    the group, and the browser remembers which groups are folded. Without a
    label, the items are drawn alone and nothing folds.
    Ported from the sidebar group of Filament's panels package (inherited/README.md).

    $label  the title of the group, or null
    $slot   its items (x-trama::panel.navigation-item)
--}}
@props(['label' => null])

@php
    use Trama\Inherited\Support\Icons\Heroicon;

    $itemsId = 'fi-sidebar-group-items-'.substr(md5((string) $label), 0, 8);
@endphp

@if ($label === null)
<li class="fi-sidebar-group">
    <ul class="fi-sidebar-group-items">{{ $slot }}</ul>
</li>
@else
<li
    x-data="{ label: @js($label) }"
    data-group-label="{{ $label }}"
    x-bind:class="{ 'fi-collapsed': $store.sidebar.groupIsCollapsed(label) }"
    class="fi-sidebar-group fi-collapsible"
>
    <div x-on:click="$store.sidebar.toggleCollapsedGroup(label)" class="fi-sidebar-group-btn">
        <span class="fi-sidebar-group-label">{{ $label }}</span>

        <x-trama-inherited::icon-button
            color="gray"
            :icon="Heroicon::ChevronUp"
            :label="$label"
            :aria-controls="$itemsId"
            x-bind:aria-expanded="! $store.sidebar.groupIsCollapsed(label)"
            x-on:click.stop="$store.sidebar.toggleCollapsedGroup(label)"
            class="fi-sidebar-group-collapse-btn"
        />
    </div>

    <ul
        id="{{ $itemsId }}"
        x-show="! $store.sidebar.groupIsCollapsed(label)"
        x-collapse.duration.200ms
        class="fi-sidebar-group-items"
    >{{ $slot }}</ul>
</li>
@endif
