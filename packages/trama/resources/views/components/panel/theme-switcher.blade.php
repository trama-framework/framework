{{--
    Lets the person choose between the light theme, the dark theme and the theme of the system.
    Ported from Filament's panels package (inherited/README.md).

    $data  Trama\Screen\Panel\PanelShellData
--}}
@props(['data'])

@php
    use Trama\Inherited\Support\Icons\Heroicon;

    use function Trama\Inherited\Support\generate_icon_html;

    $themes = [
        'light' => Heroicon::Sun,
        'dark' => Heroicon::Moon,
        'system' => Heroicon::ComputerDesktop,
    ];
@endphp

<x-trama-inherited::dropdown placement="bottom-end" teleport>
    <x-slot name="trigger">
        <x-trama-inherited::icon-button
            color="gray"
            :icon="Heroicon::OutlinedSwatch"
            icon-size="lg"
            :label="__('trama::layout.theme.label')"
        />
    </x-slot>

    <div
        x-data="{ theme: null }"
        x-init="
            $watch('theme', () => {
                $dispatch('theme-changed', theme)
            })

            theme = localStorage.getItem('filament:theme:mode') || @js($data->defaultThemeMode())
        "
        role="group"
        aria-label="{{ __('trama::layout.theme.label') }}"
        class="fi-theme-switcher"
    >
        @foreach ($themes as $theme => $icon)
            <button
                aria-label="{{ __("trama::layout.theme.{$theme}") }}"
                role="menuitemradio"
                tabindex="-1"
                type="button"
                x-on:click="(theme = @js($theme)) && close()"
                x-tooltip="{
                    content: @js(__("trama::layout.theme.{$theme}")),
                    theme: $store.theme,
                }"
                x-bind:aria-checked="theme === @js($theme) ? 'true' : 'false'"
                x-bind:class="{ 'fi-active': theme === @js($theme) }"
                class="fi-theme-switcher-btn"
            >
                {{ generate_icon_html($icon) }}
            </button>
        @endforeach
    </div>
</x-trama-inherited::dropdown>
