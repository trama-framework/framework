{{--
    The welcome page: what WelcomePage shows where a panel declares it. It says
    the panel is running and what to do next, with no name of the project.
--}}
@php /** @var \Trama\Screen\Page\WelcomePageData $data */ @endphp

<x-trama::panel.shell :data="$data->shell" :menu="$data->menu" :footer="$data->footer" :sidebar-footer="$data->sidebarFooter">
    <div class="fi-page">
        <div class="trama-welcome">
            <h1 class="trama-welcome-heading">{{ __('trama::layout.welcome.heading') }}</h1>
            <p class="trama-welcome-text">{{ __('trama::layout.welcome.text') }}</p>

            <div class="trama-welcome-links">
                <x-trama-inherited::button tag="a" :href="$data->documentationUrl" target="_blank" color="primary">
                    {{ __('trama::layout.welcome.documentation') }}
                </x-trama-inherited::button>

                @if ($data->galleryUrl !== null)
                    <x-trama-inherited::button tag="a" :href="$data->galleryUrl" color="gray">
                        {{ __('trama::layout.welcome.gallery') }}
                    </x-trama-inherited::button>
                @endif
            </div>

            <dl class="trama-welcome-facts">
                <div>
                    <dt>{{ __('trama::layout.welcome.page') }}</dt>
                    <dd>{{ __('trama::layout.welcome.page_text') }}</dd>
                </div>

                @if ($data->hasLogin)
                    <div>
                        <dt>{{ __('trama::layout.welcome.login') }}</dt>
                        <dd>{{ __('trama::layout.welcome.login_text') }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </div>
</x-trama::panel.shell>
