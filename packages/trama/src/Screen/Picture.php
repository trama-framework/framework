<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * A picture in the place of the text of a value or of a cell: a logo, a
 * photo, a preview, at the address the data gives, at a height of the scale
 * of the panel. The text is its alternative: a screen reader reads it, and it
 * is seen where the picture does not load.
 *
 * @internal
 */
final readonly class Picture
{
    private function __construct(
        public string $url,
        public Size $size,
        public string $text,
    ) {}

    /** The picture of an address, or null for none: the text is drawn. */
    public static function of(?string $url, Size $size, string $text): ?self
    {
        return $url === null || trim($url) === '' ? null : new self($url, $size, $text);
    }

    /**
     * The picture, with the classes of its heights from each screen, when it has them.
     *
     * @param  string  $screens  the classes of its heights from each screen
     */
    public function toHtml(string $screens = ''): string
    {
        $size = match ($this->size) {
            Size::Small => 'small',
            Size::Medium => 'medium',
            Size::Large => 'large',
            Size::ExtraLarge => 'extra-large',
        };

        return '<img class="trama-picture trama-picture-'.$size.($screens === '' ? '' : ' '.$screens).'" src="'.e($this->url).'" alt="'.e($this->text).'" loading="lazy">';
    }
}
