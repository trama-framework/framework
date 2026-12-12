<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * Where a field stands when it is a filter of a table: in a row above the
 * table, its value bound to the page, never required nor disabled, with its
 * label above or inside the box and, for a select, one more option at the
 * top: the blank, which says the filter is not used.
 *
 * @internal
 */
final readonly class AsAFilter
{
    /**
     * @param  string  $key  what tells the filters of one table from the ones of the others on the same page
     * @param  bool  $labelInside  whether the label stands inside the box, in place of an empty value
     * @param  string  $blank  what the blank option of a select says
     */
    public function __construct(
        public string $key,
        public bool $labelInside,
        public string $blank,
    ) {}
}
