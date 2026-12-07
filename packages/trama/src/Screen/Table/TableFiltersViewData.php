<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Support\HtmlString;

/**
 * What the view of a table receives to draw its filters: the fields, already
 * drawn, and what "Apply" and "Clear" do.
 */
final readonly class TableFiltersViewData
{
    /**
     * @param  string  $key  what tells this row of filters from another one of the same page
     * @param  list<HtmlString>  $fields  each field, drawn with its label, bound to the page and not to the server
     * @param  array<string, string>  $values  the value of each filter, by its name. The blank is ""
     * @param  string  $applyMethod  the method of the server that applies the filters, called with their values
     * @param  list<string>  $applyArguments  what that method is called with before the values
     * @param  ?ServerCall  $clear  what "Clear" asks of the server, or null when every filter is blank and there is nothing to clear
     */
    public function __construct(
        public string $key,
        public array $fields,
        public array $values,
        public string $applyMethod,
        public array $applyArguments,
        public string $applyLabel,
        public ?ServerCall $clear,
        public string $clearLabel,
    ) {}
}
