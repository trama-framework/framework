@props([
    'color' => 'gray',
    'controls' => null,
    'description' => null,
    'footer' => null,
    'heading' => null,
    'icon' => null,
    'iconColor' => null,
    'iconSize' => null,
])

@php
    use Trama\Inherited\Support\Enums\IconSize;
    use Trama\Inherited\Support\View\ComponentAttributeBag;
    use Trama\Inherited\Support\View\Components\CalloutComponent;
    use Trama\Inherited\Support\View\Components\CalloutComponent\IconComponent;

    use function Trama\Inherited\Support\generate_icon_html;
    use function Trama\Inherited\Support\is_slot_empty;

    if (filled($iconSize) && (! $iconSize instanceof IconSize)) {
        $iconSize = IconSize::tryFrom($iconSize) ?? $iconSize;
    }

    $iconColor ??= $color;

    $hasDescription = filled((string) $description);
    $hasHeading = filled($heading);
    $hasFooter = ! is_slot_empty($footer);
    $hasIcon = filled($icon);
    $hasControls = ! is_slot_empty($controls);
@endphp

<div
    {{
        $attributes
            ->color(CalloutComponent::class, $color)
            ->class(['fi-callout'])
    }}
>
    @if ($hasIcon)
        {{
            generate_icon_html(
                $icon,
                attributes: (new ComponentAttributeBag(['aria-hidden' => 'true']))
                    ->color(IconComponent::class, $iconColor)
                    ->class(['fi-callout-icon']),
                size: $iconSize ?? IconSize::Large,
            )
        }}
    @endif

    @if ($hasHeading || $hasDescription || $hasFooter)
        <div class="fi-callout-main">
            @if ($hasHeading || $hasDescription)
                <div class="fi-callout-text">
                    @if ($hasHeading)
                        <h4 class="fi-callout-heading">
                            {{ $heading }}
                        </h4>
                    @endif

                    @if ($hasDescription)
                        <p class="fi-callout-description">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            @endif

            @if ($hasFooter)
                <div class="fi-callout-footer">
                    {{ $footer }}
                </div>
            @endif
        </div>
    @endif

    @if ($hasControls)
        <div class="fi-callout-controls">
            {{ $controls }}
        </div>
    @endif
</div>
