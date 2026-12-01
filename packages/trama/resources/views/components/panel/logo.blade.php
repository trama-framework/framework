{{--
    The logo of a panel: the image of its theme, or its name when the theme has none.
    Ported from Filament's panels package (inherited/README.md).

    $data  Trama\Screen\Panel\PanelShellData
--}}
@props(['data'])

<a href="{{ $data->homeUrl }}">
    @if ($data->logoUrl === null)
        <div class="fi-logo">{{ $data->panelName }}</div>
    @else
        <img
            alt="{{ $data->panelName }}"
            src="{{ $data->logoUrl }}"
            style="height: {{ $data->logoHeight }}"
            @class(['fi-logo', 'fi-logo-light' => $data->darkLogoUrl !== null])
        />

        @if ($data->darkLogoUrl !== null)
            <img
                alt="{{ $data->panelName }}"
                src="{{ $data->darkLogoUrl }}"
                style="height: {{ $data->logoHeight }}"
                class="fi-logo fi-logo-dark"
            />
        @endif
    @endif
</a>
