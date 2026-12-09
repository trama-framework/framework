{{--
    The login page of the panel over GitHub when this application has no OAuth
    App yet: it says what to set, and where. Nobody is sent to GitHub from here.
--}}
@php /** @var \Trama\Screen\Auth\LoginViewData $data */ @endphp

<x-trama::auth.page :data="$data">
    <h1 class="trama-login-heading">This panel is not set up yet</h1>
    <p class="trama-login-panel">It signs people in on GitHub, and it needs an OAuth App of yours to do so.</p>

    <ol class="github-setup" style="margin-top: 1.5rem; padding-inline-start: 1.25rem; list-style: decimal; display: grid; gap: 0.75rem; font-size: 0.875rem; line-height: 1.5; text-align: start;">
        <li>On GitHub, open Settings, Developer settings, OAuth Apps, and create a new OAuth App.</li>
        <li>Give it this callback address: <code style="overflow-wrap: anywhere;">{{ url('/github/login/callback') }}</code></li>
        <li>In the file <code>demo/.env</code>, set <code>GITHUB_CLIENT_ID</code> and <code>GITHUB_CLIENT_SECRET</code> to the id and to a secret of that app.</li>
        <li>Open this page again.</li>
    </ol>
</x-trama::auth.page>
