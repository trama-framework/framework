<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Avatar;

/**
 * What the view of a display receives of one value.
 *
 * @internal
 */
final readonly class DisplayValueViewData
{
    /**
     * @param  string  $text  the value, or the short dash of a value that is missing
     * @param  bool  $missing  whether the value is missing
     * @param  string  $classes  the classes of its size, colour and weight
     * @param  ?Avatar  $avatar  the picture before the text, or null
     * @param  ?string  $badge  the classes of the badge the text is drawn in, or null for a text drawn plain
     * @param  string  $align  where it stands across its room: left, center or right
     * @param  ?Htmlable  $content  what is drawn in the place of the text, drawn already, such as an icon; null for the text
     * @param  bool  $labelHidden  whether the label is read by a screen reader and not seen
     */
    public function __construct(
        public string $label,
        public string $text,
        public bool $missing,
        public string $classes,
        public ?Avatar $avatar = null,
        public ?string $badge = null,
        public string $align = 'left',
        public ?Htmlable $content = null,
        public bool $labelHidden = false,
    ) {}
}
