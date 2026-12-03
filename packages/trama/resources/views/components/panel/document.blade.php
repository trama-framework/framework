{{--
    The document of a panel: its head, with the styles and the theme, and its body.
    The shell and the login page are both drawn inside it.

    $data     Trama\Screen\Panel\PanelShellData
    $scripts  whether the scripts of the panel are loaded. A page that is plain HTML does not need them.
--}}
@props(['data', 'scripts' => true])

@php
    use Trama\Screen\Theme\DarkMode;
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

        @if ($scripts)
            @foreach ($data->scriptUrls as $scriptUrl)
                <script src="{{ $scriptUrl }}" defer></script>
            @endforeach

            @livewireStyles
        @endif
    </head>

    <body {{ $attributes->class(['fi-body', "fi-panel-{$data->panelKey}"]) }}>
        {{ $slot }}

        @if ($scripts)
            @livewireScripts
        @endif
    </body>
</html>
