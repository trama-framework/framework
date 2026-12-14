<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * A picture in the place of the text of a value or of a cell: a logo, a
 * photo, a preview, at the address the data gives. The text is its
 * alternative: a screen reader reads it, and it is seen where the picture
 * does not load. Until the file of the picture arrives, its box is a
 * skeleton, grey as the one of a block.
 *
 * @internal
 */
final readonly class Picture
{
    private function __construct(
        public string $url,
        public string $text,
    ) {}

    /** The picture of an address, or null for none: nothing is drawn. */
    public static function of(?string $url, string $text): ?self
    {
        return $url === null || trim($url) === '' ? null : new self($url, $text);
    }

    /**
     * The picture, with the classes of its measures and of its shape, and
     * the style that holds the measures written free.
     *
     * @param  string  $classes  the classes of its height, its width and its shape, on every screen and from each screen
     * @param  string  $style  the measures written as CSS writes them, not escaped yet
     */
    public function toHtml(string $classes, string $style = ''): string
    {
        // It is drawn waiting for its file: the script of Trama ends the wait when the file arrives or fails.
        return '<img class="trama-picture trama-loading'.($classes === '' ? '' : ' '.$classes).'"'.($style === '' ? '' : ' style="'.e($style).'"').' src="'.e($this->url).'" alt="'.e($this->text).'" loading="lazy">';
    }
}
