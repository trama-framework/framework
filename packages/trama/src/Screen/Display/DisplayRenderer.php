<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Trama\Screen\Badge;
use Trama\Screen\Color;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * Draws the values of a display: builds what its view receives and hands it
 * over as $data. A size, a colour and a weight become classes of the scale of
 * the panel, never a number of pixels.
 *
 * @internal
 */
final readonly class DisplayRenderer
{
    public function __construct(
        private Factory $view,
        private Translator $translator,
    ) {}

    /**
     * The skeleton of a display that loads apart: the values its function
     * gave with no record, each label as it will be and, in the place of
     * each text, a grey bar of the size the text will have.
     *
     * @param  list<DisplayValue>  $values
     */
    public function skeleton(array $values, string $loading): View
    {
        return $this->render($values, $loading);
    }

    /**
     * @param  list<DisplayValue>  $values
     * @param  ?string  $loading  for a skeleton, what a screen reader hears while the display loads
     */
    public function render(array $values, ?string $loading = null): View
    {
        $dash = $this->text('missing');

        /** @var view-string $view */
        $view = 'trama::display.index';

        return $this->view->make($view, ['data' => new DisplayViewData(
            values: array_map(static function (DisplayValue $value) use ($dash, $loading): DisplayValueViewData {
                $missing = $value->text === null || $value->text === '';

                return new DisplayValueViewData(
                    label: $value->label,
                    text: $missing ? $dash : (string) $value->text,
                    missing: $missing,
                    classes: implode(' ', [
                        'trama-display-size-'.match ($value->resolvedSize()) {
                            Size::Small => 'small',
                            Size::Medium => 'medium',
                            Size::Large => 'large',
                            Size::ExtraLarge => 'extra-large',
                        },
                        'trama-display-weight-'.match ($value->resolvedWeight()) {
                            Weight::Normal => 'normal',
                            Weight::Medium => 'medium',
                            Weight::Bold => 'bold',
                        },
                        // A missing value is muted, whatever its colour: the dash says nothing.
                        'trama-display-color-'.($missing ? 'muted' : match ($value->resolvedColor()) {
                            Color::Default => 'default',
                            Color::Muted => 'muted',
                            Color::Primary => 'primary',
                            Color::Success => 'success',
                            Color::Warning => 'warning',
                            Color::Danger => 'danger',
                            Color::Info => 'info',
                        }),
                    ]),
                    // A skeleton has no picture yet: its grey bar stands for the text and the avatar.
                    avatar: $loading === null ? $value->resolvedAvatar() : null,
                    // A missing value draws no badge: its short dash is what says it is missing.
                    badge: $missing || $value->resolvedBadge() === null ? null : Badge::classOf($value->resolvedBadge()),
                    wide: $value->isWide(),
                );
            }, $values),
            missingLabel: $this->text('missing_label'),
            loading: $loading,
        )]);
    }

    private function text(string $key): string
    {
        $text = $this->translator->get("trama::display.{$key}");

        return is_string($text) ? $text : $key;
    }
}
