<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of a form receives: its fields, drawn already, and its
 * buttons.
 *
 * @internal
 */
final readonly class FormViewData
{
    /**
     * @param  list<Htmlable>  $fields  the fields, drawn, in order
     * @param  list<FormActionViewData>  $actions  the buttons, in order
     * @param  int  $firstSubmit  the place of the first submit among the actions: the one Enter takes
     * @param  ?string  $loading  for a skeleton, what a screen reader hears while the form loads; null for the form itself
     * @param  string  $home  where a cancel leads when there is no page of the panel to go back to; the empty text outside a panel
     */
    public function __construct(
        public array $fields,
        public array $actions,
        public int $firstSubmit,
        public ?string $loading = null,
        public string $home = '',
    ) {}
}
