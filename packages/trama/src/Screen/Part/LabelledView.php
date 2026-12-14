<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Illuminate\Support\HtmlString;
use Trama\Screen\Display\DisplayValueViewData;
use Trama\Screen\Service\StyleClasses;

/**
 * Draws a piece with its label, in every place, with one view: the label
 * above what the piece draws, or below it, the two tied as a term and its
 * description, which is how a screen reader says them.
 *
 * @internal
 */
final readonly class LabelledView
{
    /**
     * A piece under its label.
     *
     * @param  string  $content  what the piece draws, drawn already
     * @param  string  $classes  the classes of what it draws: its size, colour and weight
     * @param  bool  $skeleton  whether a grey bar stands where the piece will be
     */
    public static function draw(Label $label, string $content, string $classes, bool $skeleton = false): string
    {
        /** @var view-string $view */
        $view = 'trama::display.value';

        return view($view, ['data' => new DisplayValueViewData(
            label: $label->html(),
            labelClasses: $label->style->classes(),
            below: StyleClasses::below($label->style->below),
            classes: $classes,
            content: new HtmlString($content),
            skeleton: $skeleton,
        )])->render();
    }
}
