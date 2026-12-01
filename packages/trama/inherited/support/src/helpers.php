<?php

namespace Trama\Inherited\Support;

use BackedEnum;
use Trama\Inherited\Support\Contracts\LoadingIndicator;
use Trama\Inherited\Support\Contracts\ScalableIcon;
use Trama\Inherited\Support\Enums\IconSize;
use Trama\Inherited\Support\Facades\FilamentColor;
use Trama\Inherited\Support\Facades\FilamentIcon;
use Trama\Inherited\Support\Facades\FilamentView;
use Trama\Inherited\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
use Trama\Inherited\Support\View\Components\Contracts\HasColor;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Translation\MessageSelector;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;

if (! function_exists('Trama\Inherited\Support\encode_key_segments')) {
    function encode_key_segments(string ...$segments): string
    {
        return implode('', array_map(static fn (string $segment): string => strlen($segment) . ':' . $segment, $segments));
    }
}

if (! function_exists('Trama\Inherited\Support\format_money')) {
    /**
     * @deprecated Use `Illuminate\Support\Number::currency()` instead.
     */
    function format_money(float | int $money, string $currency, int $divideBy = 0): string
    {
        if ($divideBy) {
            $money /= $divideBy;
        }

        return Number::currency($money, $currency);
    }
}

if (! function_exists('Trama\Inherited\Support\format_number')) {
    /**
     * @deprecated Use `Illuminate\Support\Number::format()` instead.
     */
    function format_number(float | int $number): string
    {
        return Number::format($number);
    }
}

if (! function_exists('Trama\Inherited\Support\locale_has_pluralization')) {
    function locale_has_pluralization(): bool
    {
        $locale = app()->getLocale();

        return (new MessageSelector)->getPluralIndex($locale, 10) > 0;
    }
}

if (! function_exists('Trama\Inherited\Support\get_component_color_classes')) {
    /**
     * @param  class-string<HasColor>  $component
     * @return array<string>
     */
    function get_component_color_classes(string | HasColor $component, ?string $color): array
    {
        if (blank($color)) {
            return [];
        }

        return FilamentColor::getComponentClasses($component, $color);
    }
}

if (! function_exists('Trama\Inherited\Support\prepare_inherited_attributes')) {
    function prepare_inherited_attributes(ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        $originalAttributes = $attributes->getAttributes();

        $preparedAttributes = [];

        foreach ($originalAttributes as $name => $value) {
            $name = (string) $name;

            if (str_starts_with($name, 'x-') || str_starts_with($name, 'data-')) {
                continue;
            }

            $preparedAttributes[Str::camel($name)] = $value;
        }

        $preparedAttributes = array_merge($preparedAttributes, $originalAttributes);

        $attributes->setAttributes($preparedAttributes);

        return $attributes;
    }
}

if (! function_exists('Trama\Inherited\Support\is_slot_empty')) {
    function is_slot_empty(?Htmlable $slot): bool
    {
        if ($slot === null) {
            return true;
        }

        if (! $slot instanceof ComponentSlot) {
            $slot = new ComponentSlot($slot->toHtml());
        }

        return ! $slot->hasActualContent();
    }
}

if (! function_exists('Trama\Inherited\Support\is_app_url')) {
    function is_app_url(string $url): bool
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme && (! in_array($scheme, ['http', 'https'], strict: true))) {
            return false;
        }

        $urlHost = parse_url($url, PHP_URL_HOST);

        return (! $urlHost) || $urlHost === request()->getHost();
    }
}

if (! function_exists('Trama\Inherited\Support\generate_href_html')) {
    function generate_href_html(?string $url, bool $shouldOpenInNewTab = false, ?bool $shouldOpenInSpaMode = null, bool $hasNestedClickEventHandler = false): Htmlable
    {
        if (blank($url)) {
            return new HtmlString('');
        }

        $html = 'href="' . e($url) . '"';

        if ($shouldOpenInNewTab) {
            $html .= ' target="_blank"';
        } elseif ($shouldOpenInSpaMode ?? (FilamentView::hasSpaMode($url))) {
            if (FilamentView::hasSpaPrefetching()) {
                $html .= ' wire:navigate.hover';
            } elseif ($hasNestedClickEventHandler) {
                $html .= ' x-on:click="if (! ($event.altKey || $event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); Alpine.navigate($el.getAttribute(\'href\')) }"';
            } else {
                $html .= ' wire:navigate';
            }
        }

        return new HtmlString($html);
    }
}

if (! function_exists('Trama\Inherited\Support\generate_icon_html')) {
    /**
     * @param  string | array<string> | null  $alias
     */
    function generate_icon_html(string | BackedEnum | Htmlable | null $icon, string | array | null $alias = null, ?ComponentAttributeBag $attributes = null, ?IconSize $size = null): ?Htmlable
    {
        if (filled($alias)) {
            $icon = FilamentIcon::resolve($alias) ?: $icon;
        }

        if (blank($icon)) {
            return null;
        }

        $size ??= IconSize::Medium;

        $attributes = ($attributes ?? new FilamentComponentAttributeBag)->class([
            'fi-icon',
            "fi-size-{$size->value}",
        ]);

        if ($icon instanceof Htmlable) {
            return new HtmlString(<<<HTML
                <span {$attributes->toHtml()}>
                    {$icon->toHtml()}
                </span>
                HTML);
        }

        if (is_string($icon) && str_contains($icon, '/')) {
            // A custom image-path icon carries no intrinsic accessible name, so it would be announced by
            // its filename. Default it to decorative (`alt=""`) unless the caller named it, matching the
            // baked-in `aria-hidden` that the shipped SVG icon sets already carry.
            if (
                blank($attributes->get('alt')) &&
                blank($attributes->get('aria-label')) &&
                blank($attributes->get('aria-labelledby'))
            ) {
                $attributes = $attributes->merge(['alt' => ''], escape: false);
            }

            $icon = e($icon);

            return new HtmlString(<<<HTML
                <img src="{$icon}" {$attributes->toHtml()} />
                HTML);
        }

        if ($icon instanceof ScalableIcon) {
            $icon = $icon->getIconForSize($size);
        } elseif ($icon instanceof BackedEnum) {
            $icon = $icon->value;
        }

        return svg($icon, $attributes->get('class'), array_filter($attributes->except('class')->getAttributes(), static fn ($value): bool => $value !== false && $value !== null));
    }
}

if (! function_exists('Trama\Inherited\Support\generate_loading_indicator_html')) {
    function generate_loading_indicator_html(?ComponentAttributeBag $attributes = null, ?IconSize $size = null): Htmlable
    {
        $size ??= IconSize::Medium;

        $attributes = ($attributes ?? new FilamentComponentAttributeBag)->class([
            'fi-icon fi-loading-indicator',
            "fi-size-{$size->value}",
        ]);

        static $loadingIndicator = null;

        $loadingIndicator ??= app(LoadingIndicator::class);

        return new HtmlString($loadingIndicator->toHtml($attributes));
    }
}

if (! function_exists('Trama\Inherited\Support\get_color_css_variables')) {
    /**
     * @param  string | array{50: string, 100: string, 200: string, 300: string, 400: string, 500: string, 600: string, 700: string, 800: string, 900: string, 950: string} | null  $color
     * @param  array<int>  $shades
     */
    function get_color_css_variables(string | array | null $color, array $shades, ?string $alias = null): ?string
    {
        if ($color === null) {
            return null;
        }

        if ($alias !== null) {
            if (($overridingShades = FilamentColor::getOverridingShades($alias)) !== null) {
                $shades = $overridingShades;
            }

            if ($addedShades = FilamentColor::getAddedShades($alias)) {
                $shades = [...$shades, ...$addedShades];
            }

            if ($removedShades = FilamentColor::getRemovedShades($alias)) {
                $shades = array_diff($shades, $removedShades);
            }
        }

        $variables = [];

        if (is_string($color)) {
            foreach ($shades as $shade) {
                $variables[] = "--color-{$shade}:var(--{$color}-{$shade})";
            }
        }

        if (is_array($color)) {
            foreach ($shades as $shade) {
                $variables[] = "--color-{$shade}:{$color[$shade]}";
            }
        }

        return implode(';', $variables);
    }
}
