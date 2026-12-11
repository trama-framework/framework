<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * A swatch: a small square of a colour the data gives, such as the colour of
 * a label, before the text of a value or of a cell. The colour is written as
 * an API writes it in hexadecimal, with or without "#": "d73a4a", "#0e8a16",
 * "#fff". Anything else draws no swatch: it is data, not a choice of the
 * project.
 *
 * @internal
 */
final readonly class Swatch
{
    private function __construct(public string $hex) {}

    public static function of(?string $color): ?self
    {
        if ($color === null || preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', trim($color), $found) !== 1) {
            return null;
        }

        return new self('#'.strtolower($found[1]));
    }

    /** The swatch, drawn: decoration, since the text says the value. */
    public function toHtml(): string
    {
        return '<span class="trama-swatch" style="background-color: '.$this->hex.'" aria-hidden="true"></span>';
    }
}
