{{--
    Who is signed in, and the way out. Only drawn in a panel that has a login.

    $data  Trama\Screen\Panel\PanelShellData
--}}
@props(['data'])

<x-trama-inherited::dropdown placement="bottom-end" teleport class="fi-user-menu">
    <x-slot name="trigger">
        <button type="button" aria-label="{{ __('trama::auth.user_menu') }}" class="fi-user-menu-trigger trama-user-menu-trigger">
            <span aria-hidden="true" class="trama-user-initials">{{ $data->userInitials() }}</span>
        </button>
    </x-slot>

    <div class="trama-user-menu-who">
        <span class="trama-user-menu-name">{{ $data->userName }}</span>
        @if ($data->userEmail !== null)
            <span class="trama-user-menu-email">{{ $data->userEmail }}</span>
        @endif
    </div>

    <form method="POST" action="{{ $data->logoutUrl }}" class="trama-user-menu-out">
        @csrf

        <button type="submit" class="trama-user-menu-sign-out">{{ __('trama::auth.sign_out') }}</button>
    </form>
</x-trama-inherited::dropdown>
