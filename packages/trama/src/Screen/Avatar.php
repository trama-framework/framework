<?php

declare(strict_types=1);

namespace Trama\Screen;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Service\StyleClasses;

/**
 * An avatar: the picture at the address the project gave, over the initials
 * of the text, always a square. With no width it is drawn before a text at
 * the size of that text; with one, it is that wide, and its initials with
 * it. Trama keeps no picture and fetches none: the browser of the person
 * loads it.
 *
 * Until the file of the picture arrives, the avatar is a skeleton in its
 * shape, grey as the one of a block, with no initials.
 *
 * A picture that does not load is taken away by the script of Trama, at the
 * error the browser raises or, when the browser raised it before the script
 * was there, as soon as the script finds the picture broken; the initials
 * under it are then what is seen. The avatar is decoration: a screen reader
 * reads the text beside it.
 *
 * @internal
 */
final readonly class Avatar implements Htmlable
{
    /**
     * @param  ?string  $url  the address of the picture, or null when there is none
     * @param  ByScreen<Shape>  $shape  the shape it is cut to, on every screen and from each screen written
     * @param  string  $initials  what stands in for a missing picture, or nothing
     * @param  ByScreen<?string>  $width  its width as CSS writes it, where one is written
     */
    private function __construct(
        public ?string $url,
        public ByScreen $shape,
        public string $initials,
        public ByScreen $width,
    ) {}

    /**
     * The avatar of a text, or null when nothing would be drawn: no picture
     * with Shape::None on every screen, or no picture and no initials.
     *
     * @param  ByScreen<Shape>  $shape
     * @param  ByScreen<?string>  $width
     */
    public static function of(?string $url, ByScreen $shape, string $text, ByScreen $width): ?self
    {
        $url = $url === null || trim($url) === '' ? null : $url;
        // Where the shape is None on some screens only, the stylesheet hides the initials on those.
        $initials = array_filter($shape->written(), static fn (Shape $one): bool => $one !== Shape::None) === [] ? '' : self::initialsOf($text);

        return $url === null && $initials === '' ? null : new self($url, $shape, $initials, $width);
    }

    /** The first letter of the first two words of a text, in capitals: "acme-ana" is "AA". */
    private static function initialsOf(string $text): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return mb_strtoupper(implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }

    public function toHtml(): string
    {
        [$width, $style] = StyleClasses::measure('width', $this->width);

        $classes = implode(' ', array_filter(['trama-avatar', StyleClasses::shape($this->shape), $width], static fn (string $class): bool => $class !== ''));
        $initials = $this->initials === '' ? '' : '<span class="trama-avatar-initials">'.e($this->initials).'</span>';
        $picture = $this->url === null ? '' : '<img class="trama-loading" src="'.e($this->url).'" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()">';

        return '<span class="'.$classes.'"'.($style === '' ? '' : ' style="'.e($style).'"').' aria-hidden="true">'.$initials.$picture.'</span>';
    }
}
