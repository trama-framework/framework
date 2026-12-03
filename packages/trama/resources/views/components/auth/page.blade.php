{{--
    The page of a login: on one side what is passed to it, on the other a loom,
    drawn in the colours of the theme of the panel. The fabric is the panel:
    the fixed threads are what the API holds, and the thread that crosses them
    is the panel.

    A login page of a project can be drawn inside it, or not use it at all.

    $data  Trama\Screen\Auth\LoginViewData
--}}
@props(['data'])

<x-trama::panel.document :data="$data->shell" :scripts="false" class="trama-login-body">
    <div class="trama-login">
        <main class="trama-login-side">
            <div class="trama-login-logo">
                @if ($data->shell->logoUrl === null)
                    <span class="fi-logo">{{ $data->shell->panelName }}</span>
                @else
                    <img
                        alt="{{ $data->shell->panelName }}"
                        src="{{ $data->shell->logoUrl }}"
                        style="height: {{ $data->shell->logoHeight }}"
                        @class(['fi-logo', 'fi-logo-light' => $data->shell->darkLogoUrl !== null])
                    />

                    @if ($data->shell->darkLogoUrl !== null)
                        <img
                            alt="{{ $data->shell->panelName }}"
                            src="{{ $data->shell->darkLogoUrl }}"
                            style="height: {{ $data->shell->logoHeight }}"
                            class="fi-logo fi-logo-dark"
                        />
                    @endif
                @endif
            </div>

            <div class="trama-login-content">
                {{ $slot }}
            </div>
        </main>

        <div aria-hidden="true" class="trama-loom">
            <svg width="0" height="0" class="trama-loom-patterns">
                <defs>
                    {{-- The fixed threads, before anything crosses them. --}}
                    <pattern id="trama-loom-warp" width="48" height="48" patternUnits="userSpaceOnUse">
                        <rect class="trama-loom-warp" x="8" y="0" width="8" height="48" />
                        <rect class="trama-loom-warp" x="32" y="0" width="8" height="48" />
                    </pattern>

                    {{--
                        Plain weave: the crossing thread goes over one fixed thread and under the next,
                        and the row after it does the opposite. The thin dark marks are the shadow a
                        thread casts on the one it passes over.
                    --}}
                    <pattern id="trama-loom-weave" width="48" height="48" patternUnits="userSpaceOnUse">
                        <rect class="trama-loom-ground" width="48" height="48" />
                        <rect class="trama-loom-weft" x="0" y="8" width="48" height="8" />
                        <rect class="trama-loom-weft" x="0" y="32" width="48" height="8" />
                        <rect class="trama-loom-shade" x="6" y="8" width="2" height="8" />
                        <rect class="trama-loom-shade" x="16" y="8" width="2" height="8" />
                        <rect class="trama-loom-shade" x="30" y="32" width="2" height="8" />
                        <rect class="trama-loom-shade" x="40" y="32" width="2" height="8" />
                        <rect class="trama-loom-warp" x="8" y="0" width="8" height="48" />
                        <rect class="trama-loom-warp" x="32" y="0" width="8" height="48" />
                        <rect class="trama-loom-shade" x="8" y="30" width="8" height="2" />
                        <rect class="trama-loom-shade" x="8" y="40" width="8" height="2" />
                        <rect class="trama-loom-shade" x="32" y="6" width="8" height="2" />
                        <rect class="trama-loom-shade" x="32" y="16" width="8" height="2" />
                        <rect class="trama-loom-weft" x="4" y="32" width="16" height="8" />
                        <rect class="trama-loom-weft" x="28" y="8" width="16" height="8" />
                    </pattern>
                </defs>
            </svg>

            <svg class="trama-loom-threads" width="100%" height="100%"><rect width="100%" height="100%" fill="url(#trama-loom-warp)" /></svg>

            <div class="trama-loom-fabric">
                <svg width="100%" height="100%"><rect width="100%" height="100%" fill="url(#trama-loom-weave)" /></svg>

                {{-- The newest row: it is uncovered once, from one side to the other, when the page opens. --}}
                <svg class="trama-loom-pass" width="100%" height="24"><rect class="trama-loom-ground" width="100%" height="24" /><rect width="100%" height="24" fill="url(#trama-loom-warp)" /></svg>
            </div>
        </div>
    </div>
</x-trama::panel.document>
