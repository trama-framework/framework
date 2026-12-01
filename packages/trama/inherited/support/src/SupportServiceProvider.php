<?php

namespace Trama\Inherited\Support;

use BackedEnum;
use BladeUI\Icons\Factory as BladeIconsFactory;
use Trama\Inherited\Support\Colors\ColorManager;
use Trama\Inherited\Support\Contracts\LoadingIndicator;
use Trama\Inherited\Support\Enums\GridDirection;
use Trama\Inherited\Support\Facades\FilamentColor;
use Trama\Inherited\Support\Icons\IconManager;
use Trama\Inherited\Support\View\Components\Contracts\HasColor;
use Trama\Inherited\Support\View\DefaultLoadingIndicator;
use Trama\Inherited\Support\View\ViewManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Illuminate\View\ComponentAttributeBag;

/**
 * What is left of the service provider of Filament's support package: the
 * bindings, Blade directives and macros that the inherited Blade components
 * need. Commands, asset publishing, Livewire hooks and the HTML sanitizer of
 * the original are not here. See inherited/README.md.
 */
class SupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ColorManager::class, fn () => new ColorManager);
        $this->app->scoped(IconManager::class, fn () => new IconManager);
        $this->app->scoped(ViewManager::class, fn () => new ViewManager);

        $this->app->bind(LoadingIndicator::class, DefaultLoadingIndicator::class);

        $this->callAfterResolving(BladeIconsFactory::class, function (BladeIconsFactory $factory): void {
            $factory->add('filament', [
                'path' => __DIR__ . '/../resources/svg',
                'prefix' => 'fi',
            ]);
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'trama-inherited');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'trama-inherited');

        Blade::directive('capture', function (string $expression): string {
            [$name, $arguments] = str_contains($expression, ',') ?
                array_map('trim', explode(',', $expression, 2)) :
                [$expression, ''];

            return "
                <?php {$name} = (function (\$args) {
                    return function ({$arguments}) use (\$args) {
                        extract(\$args, EXTR_SKIP);
                        ob_start(); ?>
            ";
        });

        Blade::directive('endcapture', function (): string {
            return "
                <?php return new \Illuminate\Support\HtmlString(ob_get_clean()); };
                    })(get_defined_vars()); ?>
            ";
        });

        Blade::directive('captureSlots', function (string $expression): string {
            return "<?php \$slotContents = get_defined_vars(); \$slots = collect({$expression})->mapWithKeys(fn (string \$slot): array => [\$slot => \$slotContents[\$slot] ?? null])->all(); unset(\$slotContents) ?>";
        });

        Blade::extend(function ($view) {
            return preg_replace('/\s*@trim\s*/m', '', $view);
        });

        // When updating this macro, also update the corresponding method in `Trama\Inherited\Support\View\ComponentAttributeBag`.
        ComponentAttributeBag::macro('color', function (string | HasColor $component, string | array | null $color): ComponentAttributeBag {
            if (is_array($color)) {
                return $this
                    ->class(['fi-color'])
                    ->style(FilamentColor::getComponentCustomStyles($component, $color));
            }

            return $this->class(FilamentColor::getComponentClasses($component, $color));
        });

        // When updating this macro, also update the corresponding method in `Trama\Inherited\Support\View\ComponentAttributeBag`.
        ComponentAttributeBag::macro('grid', function (array | int | null $columns = [], GridDirection $direction = GridDirection::Row): ComponentAttributeBag {
            if (! is_array($columns)) {
                $columns = ['lg' => $columns];
            }

            $columns = array_filter($columns);

            $columns['default'] ??= 1;

            return $this
                ->class([
                    'fi-grid',
                    'fi-grid-direction-col' => $direction === GridDirection::Column,
                    ...array_map(
                        fn (string $breakpoint): string => match ($breakpoint) {
                            'default' => ($columns[$breakpoint] > 1) ? 'fi-grid-cols' : '',
                            default => "{$breakpoint}:fi-grid-cols",
                        },
                        array_keys($columns),
                    ),
                ])
                ->style(array_map(
                    fn (string $breakpoint, int $columns): string => match ($direction) {
                        GridDirection::Row => '--cols-' . str_replace('!', 'n', str_replace('@', 'c', $breakpoint)) . ": repeat({$columns}, minmax(0, 1fr))",
                        GridDirection::Column => '--cols-' . str_replace('!', 'n', str_replace('@', 'c', $breakpoint)) . ": {$columns}",
                    },
                    array_keys($columns),
                    array_values($columns),
                ));
        });

        // When updating this macro, also update the corresponding method in `Trama\Inherited\Support\View\ComponentAttributeBag`.
        ComponentAttributeBag::macro('gridColumn', function (array | int | string | null $span = [], array | int | string | null $start = [], array | int | string | null $order = [], bool $isHidden = false): ComponentAttributeBag {
            if (! is_array($span)) {
                $span = ['lg' => $span];
            }

            if (! is_array($start)) {
                $start = ['lg' => $start];
            }

            if (! is_array($order)) {
                $order = ['lg' => $order];
            }

            $span = array_filter($span);

            $start = array_filter($start);

            $order = Arr::whereNotNull($order);

            return $this
                ->class([
                    'fi-grid-col',
                    'fi-hidden' => $isHidden || (($span['default'] ?? null) === 'hidden'),
                    ...array_map(
                        fn (string $breakpoint): string => match ($breakpoint) {
                            'default' => '',
                            default => "{$breakpoint}:fi-grid-col-span",
                        },
                        array_keys($span),
                    ),
                    ...array_map(
                        fn (string $breakpoint): string => match ($breakpoint) {
                            'default' => 'fi-grid-col-start',
                            default => "{$breakpoint}:fi-grid-col-start",
                        },
                        array_keys($start),
                    ),
                    ...array_map(
                        fn (string $breakpoint): string => match ($breakpoint) {
                            'default' => 'fi-grid-col-order',
                            default => "{$breakpoint}:fi-grid-col-order",
                        },
                        array_keys($order),
                    ),
                ])
                ->style([
                    ...array_map(
                        fn (string $breakpoint, int | string $span): string => '--col-span-' . str_replace('!', 'n', str_replace('@', 'c', $breakpoint)) . ': ' . match ($span) {
                            'full' => '1 / -1',
                            default => "span {$span} / span {$span}",
                        },
                        array_keys($span),
                        array_values($span),
                    ),
                    ...array_map(
                        fn (string $breakpoint, int $start): string => '--col-start-' . str_replace('!', 'n', str_replace('@', 'c', $breakpoint)) . ': ' . $start,
                        array_keys($start),
                        array_values($start),
                    ),
                    ...array_map(
                        fn (string $breakpoint, int $order): string => '--col-order-' . str_replace('!', 'n', str_replace('@', 'c', $breakpoint)) . ': ' . $order,
                        array_keys($order),
                        array_values($order),
                    ),
                ]);
        });

        Str::macro('sanitizeCssColor', function (string | BackedEnum | null $color): ?string {
            if ($color instanceof BackedEnum) {
                $color = $color->value;
            }

            if (blank($color)) {
                return null;
            }

            $color = trim((string) $color);

            // Accept hex colors: `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa`.
            if (preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)) {
                return $color;
            }

            // Accept a bare CSS keyword such as `red` or `transparent`.
            if (preg_match('/^[a-z]+$/i', $color)) {
                return $color;
            }

            // Security: allow functional color notations, but forbid the CSS metacharacters
            // `( ) ; : " '` inside the parentheses so the value cannot break out of the
            // `background-color` declaration to inject additional properties (e.g.
            // `red;position:fixed;background-image:url(//attacker)`) or extra function calls.
            if (preg_match('/^(?:rgb|rgba|hsl|hsla|hwb|lab|lch|oklab|oklch|color)\([^();:"\']*\)$/i', $color)) {
                return $color;
            }

            return null;
        });

        Stringable::macro('sanitizeCssColor', function (): Stringable {
            /** @phpstan-ignore-next-line */
            return new Stringable(Str::sanitizeCssColor($this->value));
        });
    }
}
