{{--
    The menu of a panel, drawn in the sidebar with the pieces every sidebar uses.

    $menu  Trama\Screen\Menu\MenuViewData
--}}
@props(['menu'])

@foreach ($menu->groups as $group)
    <x-trama::panel.navigation-group :label="$group->label">
        @foreach ($group->items as $item)
            <x-trama::panel.navigation-item :label="$item->label" :url="$item->url" :icon="$item->icon" :active="$item->current" />
        @endforeach
    </x-trama::panel.navigation-group>
@endforeach
