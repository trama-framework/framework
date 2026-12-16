<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of one cell of a column of a value receives.
 */
final readonly class TextCellViewData
{
    /**
     * @param  Htmlable  $content  what the cell shows, drawn already by its piece: its text, escaped, its badge, or the short dash of a missing value
     * @param  string  $classes  the classes of the text: whether it breaks in lines, its colour, on each screen
     */
    public function __construct(
        public Htmlable $content,
        public string $classes = '',
    ) {}
}
