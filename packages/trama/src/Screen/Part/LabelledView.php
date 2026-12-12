<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Illuminate\Support\HtmlString;
use Trama\Screen\Display\DisplayValuesViewData;
use Trama\Screen\Display\DisplayValueViewData;
use Trama\Screen\Service\StyleClasses;

/**
 * Draws pieces with their labels, in every place, with one view: side by
 * side as many as fit, each with its label above it or below it.
 *
 * @internal
 */
final readonly class LabelledView
{
    /** What the view receives for one piece and its label. */
    public static function value(Label $label, string $content, string $classes): DisplayValueViewData
    {
        return new DisplayValueViewData(
            label: $label->html(),
            labelClasses: $label->style->classes(),
            below: StyleClasses::below($label->style->below),
            classes: $classes,
            content: new HtmlString($content),
        );
    }

    /**
     * Pieces with their labels, side by side as many as fit.
     *
     * @param  list<DisplayValueViewData>  $values
     * @param  bool  $skeleton  whether a grey bar stands where each piece will be
     */
    public static function draw(array $values, bool $skeleton = false): string
    {
        /** @var view-string $view */
        $view = 'trama::display.values';

        return view($view, ['data' => new DisplayValuesViewData($values, $skeleton)])->render();
    }
}
