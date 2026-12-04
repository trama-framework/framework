{{--
    One item of the sidebar: a link to a page.
    Ported from the sidebar item of Filament's panels package (inherited/README.md).

    $label   the text of the link
    $url     where it leads
    $icon    optional, the icon already drawn (Htmlable)
    $active  whether it is the page being shown
--}}
@props(['label', 'url', 'icon' => null, 'active' => false])

<li @class(['fi-sidebar-item', 'fi-sidebar-item-has-url', 'fi-active' => $active])>
    <a href="{{ $url }}" @if ($active) aria-current="page" @endif class="fi-sidebar-item-btn">
        {{ $icon }}

        <span class="fi-sidebar-item-label">{{ $label }}</span>
    </a>
</li>
