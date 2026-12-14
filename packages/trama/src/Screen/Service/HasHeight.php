<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;

/**
 * The height of a component, written as CSS writes a length, by screen. The
 * component keeps it in its property $height, a ByScreen of its heights,
 * null where none is written.
 */
trait HasHeight
{
    /**
     * How tall it is, written as CSS writes a length: '8rem', '128px',
     * 'calc(100vh - 4rem)'. The text is passed on to CSS as it is and is
     * never checked: whatever CSS accepts is accepted, and a text CSS does
     * not understand draws as CSS draws it. It sets the height and nothing
     * else: the text ends where its value ends, at a semicolon, and what is
     * written after that is left out. A height written wins over the height
     * size() gives, from its screen up. From that screen up, or on every
     * screen with no screen; written several times, the widest screen that
     * applies wins.
     */
    public function height(string $height, ?Screen $from = null): static
    {
        return clone ($this, ['height' => $this->height->at($height, $from)]);
    }
}
