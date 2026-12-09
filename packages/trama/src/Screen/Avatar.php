<?php

declare(strict_types=1);

namespace Trama\Screen;

use Illuminate\Contracts\Support\Htmlable;

/**
 * An avatar, drawn before a text at the size of that text: the picture at
 * the address the project gave, over the initials of the text. Trama keeps
 * no picture and fetches none: the browser of the person loads it.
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
     * @param  string  $initials  what stands in for a missing picture, or nothing
     */
    private function __construct(
        public ?string $url,
        public Shape $shape,
        public string $initials,
    ) {}

    /**
     * The avatar of a text, or null when nothing would be drawn: no picture
     * with Shape::None, or no picture and no initials.
     */
    public static function of(?string $url, Shape $shape, string $text): ?self
    {
        $url = $url === null || trim($url) === '' ? null : $url;
        $initials = $shape === Shape::None ? '' : self::initialsOf($text);

        return $url === null && $initials === '' ? null : new self($url, $shape, $initials);
    }

    /** The first letter of the first two words of a text, in capitals: "acme-ana" is "AA". */
    private static function initialsOf(string $text): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return mb_strtoupper(implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }

    public function toHtml(): string
    {
        $shape = match ($this->shape) {
            Shape::None => 'none',
            Shape::Square => 'square',
            Shape::Rounded => 'rounded',
            Shape::Circle => 'circle',
        };

        $initials = $this->initials === '' ? '' : '<span class="trama-avatar-initials">'.e($this->initials).'</span>';
        $picture = $this->url === null ? '' : '<img src="'.e($this->url).'" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()">';

        return '<span class="trama-avatar trama-avatar-'.$shape.'" aria-hidden="true">'.$initials.$picture.'</span>';
    }
}
