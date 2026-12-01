{{--
    What a panel shows at its own address while it has no pages, to whoever is
    building it: where to go next, and which panel and theme are answering.
--}}
@php /** @var \Trama\Screen\Panel\WelcomeData $data */ @endphp

<x-trama::panel.shell :data="$data->shell">
    <div class="fi-page">
        <div class="trama-welcome">
            <h1 class="trama-welcome-heading">{{ __('trama::layout.welcome.heading') }}</h1>
            <p class="trama-welcome-text">{{ __('trama::layout.welcome.text') }}</p>

            <div class="trama-welcome-links">
                <x-trama-inherited::button tag="a" :href="$data->documentationUrl" target="_blank" color="primary">
                    {{ __('trama::layout.welcome.documentation') }}
                </x-trama-inherited::button>

                <x-trama-inherited::button tag="a" :href="$data->galleryUrl" color="gray">
                    {{ __('trama::layout.welcome.gallery') }}
                </x-trama-inherited::button>

                <x-trama-inherited::button tag="a" :href="$data->repositoryUrl" target="_blank" color="gray">
                    GitHub
                </x-trama-inherited::button>
            </div>

            <dl class="trama-welcome-facts">
                <div>
                    <dt>{{ __('trama::layout.welcome.panel') }}</dt>
                    <dd><code>{{ $data->panelClass }}</code> {{ __('trama::layout.welcome.at') }} <code>{{ $data->panelPath }}</code></dd>
                </div>
                <div>
                    <dt>{{ __('trama::layout.welcome.theme') }}</dt>
                    <dd><code>{{ $data->themeClass }}</code></dd>
                </div>
                <div>
                    <dt>Trama</dt>
                    <dd><code>{{ $data->version }}</code></dd>
                </div>
            </dl>

            <p class="trama-welcome-note">{{ __('trama::layout.welcome.note') }}</p>
        </div>
    </div>
</x-trama::panel.shell>
