{{--
    The login page of a panel whose login is made somewhere else: one button,
    which takes the person there. It is plain HTML and needs no script.
--}}
@php /** @var \Trama\Screen\Auth\LoginViewData $data */ @endphp

<x-trama::auth.page :data="$data">
    <h1 class="trama-login-heading">{{ __('trama::auth.heading') }}</h1>
    <p class="trama-login-panel">{{ __('trama::auth.to', ['panel' => $data->shell->panelName]) }}</p>

    @if ($data->error !== null)
        <p role="alert" class="trama-login-error">{{ $data->error }}</p>
    @endif

    {{-- A link, not a form: the address carries where the person was going, and a form sent by GET would drop it. --}}
    <div class="trama-login-form">
        <a href="{{ $data->action }}" class="trama-login-submit" autofocus>{{ __('trama::auth.continue') }}</a>
    </div>
</x-trama::auth.page>
