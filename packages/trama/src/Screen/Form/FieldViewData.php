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
    ) {}
}
