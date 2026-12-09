<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * Where a select takes its options from: a source, and the names of the two
 * properties of its records that are the value and the label of an option.
 *
 * @internal
 */
final readonly class SelectOptionsFrom
{
    /**
     * @param  class-string  $sourceClass
     */
    public function __construct(
        public string $sourceClass,
        public string $value,
        public string $label,
    ) {}
}
