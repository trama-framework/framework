<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * The moment a text tells, such as "1 day ago": the date as a machine reads
 * it, and the whole date as a person reads it, on the pointer and for a
 * screen reader. The text is drawn in a time element of HTML with both.
 *
 * @internal
 */
final readonly class TextTime
{
    /**
     * @param  string  $machine  the date as the attribute datetime of HTML writes it: 2026-12-14, or 2026-12-14T07:45:00-03:00
     * @param  string  $whole  the whole date, as the language of the application writes it
     */
    public function __construct(
        public string $machine,
        public string $whole,
    ) {}

    /**
     * The text inside its time element: the whole date on the pointer, in
     * its title, and after the text for a screen reader, which does not
     * always read a title.
     *
     * @param  string  $inner  the text, escaped already
     */
    public function html(string $inner): string
    {
        return '<time datetime="'.e($this->machine).'" title="'.e($this->whole).'">'.$inner.'<span class="fi-sr-only">, '.e($this->whole).'</span></time>';
    }
}
