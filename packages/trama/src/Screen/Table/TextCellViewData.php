<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * What the view of one cell of a text column receives.
 */
final readonly class TextCellViewData
{
    /** What $badge says of a column with a badge whose value is missing: a short dash takes its place. */
    public const string MISSING = 'missing';

    /**
     * @param  ?string  $badge  the classes of the badge the text is drawn in, MISSING for a missing value of a column with a badge, or null for a text drawn plain
     * @param  bool  $wraps  whether the text breaks in lines instead of staying on one
     * @param  bool  $missing  whether the text, formatted by the project, is missing: a short dash takes its place
     * @param  ?string  $color  the class of the colour of the text, or null for the colour of the table
     */
    public function __construct(
        public string $text,
        public ?string $badge = null,
        public bool $wraps = false,
        public bool $missing = false,
        public ?string $color = null,
    ) {}

}
