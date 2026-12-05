{{--
    The support code of the request, at the foot of the page. The styles of a
    plugin are not decided yet, so it uses the colours of the theme of the panel.
--}}
@php /** @var \App\Plugins\SupportCodeViewData $data */ @endphp

<p class="demo-support-code" style="padding: 1rem 1.5rem; font-size: 0.75rem; color: var(--gray-500);">
    Need help? Quote the support code <code>{{ $data->code }}</code>.
</p>
