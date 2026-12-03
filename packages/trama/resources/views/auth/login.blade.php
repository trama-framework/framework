{{--
    The login page of a panel: email, password, and what the API said when an
    attempt failed. It is plain HTML and needs no script.
--}}
@php /** @var \Trama\Screen\Auth\LoginViewData $data */ @endphp

<x-trama::auth.page :data="$data">
    <h1 class="trama-login-heading">{{ __('trama::auth.heading') }}</h1>
    <p class="trama-login-panel">{{ __('trama::auth.to', ['panel' => $data->shell->panelName]) }}</p>

    @if ($data->error !== null)
        <p role="alert" class="trama-login-error">{{ $data->error }}</p>
    @endif

    <form method="POST" action="{{ $data->action }}" class="trama-login-form">
        @csrf

        <div data-field-wrapper class="fi-fo-field">
            <div class="fi-fo-field-label-col">
                <div class="fi-fo-field-label-ctn">
                    <label for="email" class="fi-fo-field-label">
                        <span class="fi-fo-field-label-content">{{ __('trama::auth.email') }}</span>
                    </label>
                </div>
            </div>

            <div class="fi-fo-field-content-col">
                <x-trama-inherited::input.wrapper class="fi-fo-text-input">
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ $data->email }}"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                        @if ($data->email === '') autofocus @endif
                        class="fi-input"
                    />
                </x-trama-inherited::input.wrapper>
            </div>
        </div>

        <div data-field-wrapper class="fi-fo-field">
            <div class="fi-fo-field-label-col">
                <div class="fi-fo-field-label-ctn">
                    <label for="password" class="fi-fo-field-label">
                        <span class="fi-fo-field-label-content">{{ __('trama::auth.password') }}</span>
                    </label>
                </div>
            </div>

            <div class="fi-fo-field-content-col">
                <x-trama-inherited::input.wrapper class="fi-fo-text-input">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        @if ($data->email !== '') autofocus @endif
                        class="fi-input"
                    />
                </x-trama-inherited::input.wrapper>
            </div>
        </div>

        <button type="submit" class="trama-login-submit">{{ __('trama::auth.submit') }}</button>
    </form>
</x-trama::auth.page>
