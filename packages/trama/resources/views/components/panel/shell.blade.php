{{--
    The shell of a panel: the document, the top bar, the sidebar and the place of the page.
    Ported from the layout views of Filament's panels package (inherited/README.md).

    $data        Trama\Screen\Panel\PanelShellData
    $navigation  optional slot: the groups of the sidebar. Without it the panel has no sidebar,
                 and the page takes the whole width.
--}}
@props(['data', 'navigation' => null])

@php
    use Trama\Screen\Theme\DarkMode;

    $hasNavigation = $navigation !== null;
@endphp

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ __('trama::layout.direction') }}"
    @class(['fi', 'dark' => $data->darkMode === DarkMode::AlwaysDark])
>
    <head>
        <meta charset="utf-8" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />

        <title>{{ $data->pageTitle === $data->panelName ? $data->panelName : "{$data->pageTitle} - {$data->panelName}" }}</title>

        <style>
            [x-cloak=''],
            [x-cloak='x-cloak'],
            [x-cloak='1'] {
                display: none !important;
            }

            [x-cloak='inline-flex'] {
                display: inline-flex !important;
            }

            @media (max-width: 1023px) {
                [x-cloak='-lg'] {
                    display: none !important;
                }
            }

            @media (min-width: 1024px) {
                [x-cloak='lg'] {
                    display: none !important;
                }
            }
        </style>

        <link rel="stylesheet" href="{{ $data->stylesheetUrl }}" />

        <style>
            {!! $data->themeCss !!}

            :root {
                --default-theme-mode: {{ $data->defaultThemeMode() }};
            }

            html.fi {
                --livewire-progress-bar-color: var(--primary-500);
            }
        </style>

        <script>
            localStorage.setItem(
                'filament:theme:mode',
                @if ($data->hasThemeSwitcher())
                    localStorage.getItem('filament:theme:mode') ?? @js($data->defaultThemeMode())
                @else
                    @js($data->defaultThemeMode())
                @endif
            )

            const loadDarkMode = () => {
                const mode = localStorage.getItem('filament:theme:mode')

                document.documentElement.classList.toggle(
                    'dark',
                    mode === 'dark' ||
                        (mode === 'system' &&
                            window.matchMedia('(prefers-color-scheme: dark)').matches),
                )
            }

            loadDarkMode()

            document.addEventListener('livewire:navigated', loadDarkMode)
        </script>

        @foreach ($data->scriptUrls as $scriptUrl)
            <script src="{{ $scriptUrl }}" defer></script>
        @endforeach

        @livewireStyles
    </head>

    <body @class(['fi-body', 'fi-body-has-navigation' => $hasNavigation, 'fi-body-has-topbar', "fi-panel-{$data->panelKey}"])>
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

        @livewireScripts
    </body>
</html>
