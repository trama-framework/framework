{{--
    The support code of the request, at the foot of the sidebar. The styles of
    a plugin are not decided yet, so it brings its own few lines and uses the
    colours of the theme of the panel, one for each scheme, dark enough and
    light enough to be read on the sidebar. The code is long and the sidebar
    is narrow: it takes a line of its own and wraps, so all of it can be read
    and selected.
--}}
@php /** @var \App\Plugins\SupportCodeViewData $data */ @endphp

<style>
    .demo-support-code { font-size: 0.75rem; line-height: 1.5; color: var(--gray-600); }
    .demo-support-code code { display: block; margin-top: 0.25rem; font-family: var(--font-mono, monospace); overflow-wrap: anywhere; user-select: all; color: var(--gray-950); }
    .dark .demo-support-code { color: var(--gray-400); }
    .dark .demo-support-code code { color: white; }
</style>

<p class="demo-support-code">
    Need help? Quote the support code <code>{{ $data->code }}</code>
</p>
