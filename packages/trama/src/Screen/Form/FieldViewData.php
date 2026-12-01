<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of every field receives.
 */
final readonly class FieldViewData
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public string $name,
        public string $label,
        public mixed $value,
        public bool $required,
        public bool $disabled,
        public array $errors,
        public FieldBinding $binding,
    ) {}
}
