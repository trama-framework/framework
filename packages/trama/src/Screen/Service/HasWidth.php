<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;

/**
 * The width of a component, written as CSS writes a length, by screen. The
 * component keeps it in its property $width, a ByScreen of its widths, null
 * where none is written.
 */
trait HasWidth
{
    /**
     * How wide it is, written as CSS writes a length: '100%', '8rem',
     * '128px', 'calc(100% - 2rem)'. The text is passed on to CSS as it is
     * and is never checked: whatever CSS accepts is accepted, and a text
     * CSS does not understand draws as CSS draws it. It sets the width and
     * nothing else: the text ends where its value ends, at a semicolon, and
     * what is written after that is left out. A width written wins over
     * what size() says of the width. From that screen up, or on every
     * screen with no screen; written several times, the widest screen that
     * applies wins.
     */
    public function width(string $width, ?Screen $from = null): static
    {
        return clone ($this, ['width' => $this->width->at($width, $from)]);
    }
}
