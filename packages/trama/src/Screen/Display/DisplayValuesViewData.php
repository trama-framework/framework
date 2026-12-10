<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

/**
 * What the view of the values of a display receives: values written one
 * after the other in the same place, drawn side by side as many as fit.
 *
 * @internal
 */
final readonly class DisplayValuesViewData
{
    /**
     * @param  list<DisplayValueViewData>  $values
     * @param  string  $missingLabel  what a screen reader says of a value that is missing
     * @param  bool  $skeleton  whether a grey bar stands where each text will be
     */
    public function __construct(
        public array $values,
        public string $missingLabel,
        public bool $skeleton = false,
    ) {}
}
