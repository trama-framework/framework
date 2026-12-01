@props([
    'afterHeader' => null,
    'aside' => false,
    'collapsed' => false,
    'collapseId' => null,
    'collapsible' => false,
    'compact' => false,
    'contained' => true,
    'contentBefore' => false,
    'description' => null,
    'divided' => false,
    'footer' => null,
    'hasContentEl' => true,
    'heading' => null,
    'headingTag' => 'h2',
    'icon' => null,
    'iconColor' => 'gray',
    'iconSize' => null,
    'persistCollapsed' => false,
    'secondary' => false,
])

@php
    use Trama\Inherited\Support\Enums\IconSize;
    use Trama\Inherited\Support\Icons\Heroicon;
    use Trama\Inherited\Support\View\ComponentAttributeBag;
    use Trama\Inherited\Support\View\Components\SectionComponent\IconComponent;
    use Trama\Inherited\Support\View\SupportIconAlias;
    use Illuminate\Support\Js;

    use function Trama\Inherited\Support\is_slot_empty;

    if (filled($iconSize) && (! $iconSize instanceof IconSize)) {
        $iconSize = IconSize::tryFrom($iconSize) ?? $iconSize;
    }

    $hasDescription = filled((string) $description);
    $hasHeading = filled($heading);
    $hasIcon = filled($icon);
    $hasHeader = $hasIcon || $hasHeading || $hasDescription || $collapsible || (! is_slot_empty($afterHeader));
    $hasContentContainer = (! is_slot_empty($slot)) || (! is_slot_empty($footer));
@endphp

<section
    {{-- TODO: Investigate Livewire bug - https://github.com/filamentphp/filament/pull/8511 --}}
    x-data="{
        isCollapsed: @if ($persistCollapsed) $persist(@js($collapsed)).as(`filament:section:collapsed:${@js($collapseId) ?? $el.id}`) @else @js($collapsed) @endif,
    }"
    @if ($collapsible)
        x-id="['fi-section-content']"
        x-on:collapse-section.window="if ($event.detail.id == (@js($collapseId) ?? $el.id)) isCollapsed = true"
        x-on:expand="isCollapsed = false"
        x-on:expand-section.window="if ($event.detail.id == (@js($collapseId) ?? $el.id)) isCollapsed = false"
        x-on:open-section.window="if ($event.detail.id == (@js($collapseId) ?? $el.id)) isCollapsed = false"
        x-on:toggle-section.window="if ($event.detail.id == (@js($collapseId) ?? $el.id)) isCollapsed = ! isCollapsed"
        x-bind:class="isCollapsed && 'fi-collapsed'"
    @endif
    {{
        $attributes->class([
            'fi-section',
            'fi-section-not-contained' => ! $contained,
            'fi-section-has-content-before' => $contentBefore,
            'fi-section-has-header' => $hasHeader,
            'fi-aside' => $aside,
            'fi-compact' => $compact,
            'fi-collapsible' => $collapsible,
            'fi-divided' => $divided,
            'fi-secondary' => $secondary,
        ])
    }}
>
    @if ($hasHeader)
        <header
            @if ($collapsible)
                x-on:click="if (! $event.target.closest('.fi-section-header-after-ctn')) isCollapsed = ! isCollapsed"
            @endif
            class="fi-section-header"
        >
            {{
                \Trama\Inherited\Support\generate_icon_html($icon, attributes: (new ComponentAttributeBag)
                    ->color(IconComponent::class, $iconColor), size: $iconSize ?? IconSize::Large)
            }}

            @if ($hasHeading || $hasDescription || (! is_slot_empty($afterHeader)))
                <div
                    @class([
                        'fi-section-header-content',
                        'fi-section-header-content-has-heading' => $hasHeading || $hasDescription,
                    ])
                >
                    @if ($hasHeading || $hasDescription)
                        <div class="fi-section-header-text-ctn">
                            @if ($hasHeading)
                                <{{ $headingTag }}
                                    class="fi-section-header-heading"
                                >
                                    {{ $heading }}
                                </{{ $headingTag }}>
                            @endif

                            @if ($hasDescription)
                                <p class="fi-section-header-description">
                                    {{ $description }}
                                </p>
                            @endif
                        </div>
                    @endif

                    @if (! is_slot_empty($afterHeader))
                        <div class="fi-section-header-after-ctn">
                            {{ $afterHeader }}
                        </div>
                    @endif
                </div>
            @endif

            @if ($collapsible)
                {{-- The content container is not rendered when the slot and footer are empty, so `aria-controls` must not reference it then. --}}
                <x-trama-inherited::icon-button
                    color="gray"
                    :icon="Heroicon::ChevronUp"
                    :icon-alias="SupportIconAlias::SECTION_COLLAPSE_BUTTON"
                    :label="__($collapsed ? 'trama-inherited::components/section.actions.expand.label' : 'trama-inherited::components/section.actions.collapse.label')"
                    :x-bind:aria-label="'isCollapsed ? ' . Js::from(__('trama-inherited::components/section.actions.expand.label')) . ' : ' . Js::from(__('trama-inherited::components/section.actions.collapse.label'))"
                    aria-expanded="{{ $collapsed ? 'false' : 'true' }}"
                    x-bind:aria-expanded="(! isCollapsed).toString()"
                    :x-bind:aria-controls="$hasContentContainer ? '$id(\'fi-section-content\')' : null"
                    x-on:click.stop="isCollapsed = ! isCollapsed"
                    class="fi-section-collapse-btn"
                />
            @endif
        </header>
    @endif

    @if ($hasContentContainer)
        <div
            @if ($collapsible)
                x-bind:id="$id('fi-section-content')"
                @if ($collapsed || $persistCollapsed)
                    x-cloak
                @endif
            @endif
            class="fi-section-content-ctn"
        >
            @if ($hasContentEl)
                <div class="fi-section-content">
                    {{ $slot }}
                </div>
            @else
                {{ $slot }}
            @endif

            @if (! is_slot_empty($footer))
                <footer class="fi-section-footer">
                    {{ $footer }}
                </footer>
            @endif
        </div>
    @endif
</section>
