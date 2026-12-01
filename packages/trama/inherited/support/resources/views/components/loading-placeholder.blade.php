@props([
    'loadingLabel' => null,
])

@php
    use Trama\Inherited\Support\Enums\IconSize;
@endphp

<span aria-hidden="true" {{ $attributes->class(['fi-loading-placeholder']) }}>
    {{ \Trama\Inherited\Support\generate_loading_indicator_html(size: IconSize::Small) }}

    <span>{{ $loadingLabel ?? __('trama-inherited::loading.label') }}</span>
</span>
