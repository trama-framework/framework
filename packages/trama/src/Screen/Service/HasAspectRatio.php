<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;

/**
 * The proportion of a component, its width to its height, written as CSS
 * writes aspect-ratio, by screen. The component keeps it in its property
 * $aspectRatio, a ByScreen of its proportions, null where none is written.
 */
trait HasAspectRatio
{
    /**
     * Its width to its height, written as CSS writes aspect-ratio: '16 / 9',
     * '1', '4 / 3'. The text is passed on to CSS as it is and is never
     * checked: whatever CSS accepts is accepted, and a text CSS does not
     * understand draws as CSS draws it. It sets the proportion and nothing
     * else: the text ends where its value ends, at a semicolon, and what is
     * written after that is left out. With one measure it gives the other,
     * so the box is known before the picture arrives; with a width and a
     * height both written, they win, as in CSS. From that screen up, or on
     * every screen with no screen; written several times, the widest screen
     * that applies wins.
     */
    public function aspectRatio(string $aspectRatio, ?Screen $from = null): static
    {
        return clone ($this, ['aspectRatio' => $this->aspectRatio->at($aspectRatio, $from)]);
    }
}
