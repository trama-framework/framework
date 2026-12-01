@props([
    'alias' => null,
    'icon' => null,
    'size' => null,
])

{{ \Trama\Inherited\Support\generate_icon_html($icon, $alias, $attributes, $size) }}
