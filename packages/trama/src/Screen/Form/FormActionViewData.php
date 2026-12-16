<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * One button of a form, as the view of the form receives it.
 *
 * @internal
 */
final readonly class FormActionViewData
{
    /**
     * @param  bool  $submits  whether it submits the form, or cancels it
     * @param  int  $index  its place among the actions of the form: what a submit is asked by
     * @param  bool  $first  whether it is the first submit of the form, the one Enter takes
     */
    public function __construct(
        public string $label,
        public bool $submits,
        public int $index,
        public bool $first,
    ) {}
}
