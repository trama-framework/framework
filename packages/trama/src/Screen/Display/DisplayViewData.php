<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

/**
 * What the view of a display receives.
 *
 * @internal
 */
final readonly class DisplayViewData
{
    /**
     * @param  list<DisplayValueViewData>  $values
     * @param  string  $missingLabel  what a screen reader says of a value that is missing
     * @param  ?string  $loading  for the skeleton of a display that loads apart, what a screen reader hears meanwhile; null for a display with its record
     */
    public function __construct(
        public array $values,
        public string $missingLabel,
        public ?string $loading = null,
    ) {}
}
