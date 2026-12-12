<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of every field receives.
 */
final readonly class FieldViewData
{
    /**
     * @param  list<string>  $errors
     * @param  ?string  $hint  the hint of the project, in the tooltip of the (i) of the field, or null
     * @param  ?Htmlable  $prefix  what stands inside the box before the value, drawn: a text or an icon
     * @param  ?Htmlable  $suffix  what stands inside the box after the value, drawn: a text or an icon
     * @param  bool  $labelInside  whether the label stands inside the box, in place of an empty value, and not above it
     * @param  ?Htmlable  $labelContent  the label drawn, its icon and its text, hidden when its style says; null for the label as it is written
     * @param  string  $labelClasses  the classes of the label: its size, colour, weight and alignment
     * @param  string  $hintClasses  the classes of the text of the hint in its tooltip: its size, colour, weight and alignment
     */
    public function __construct(
        public string $name,
        public string $label,
        public mixed $value,
        public bool $required,
        public bool $disabled,
        public array $errors,
        public FieldBinding $binding,
        public ?string $hint = null,
        public ?Htmlable $prefix = null,
        public ?Htmlable $suffix = null,
        public bool $labelInside = false,
        public ?Htmlable $labelContent = null,
        public string $labelClasses = '',
        public string $hintClasses = '',
    ) {}
}
