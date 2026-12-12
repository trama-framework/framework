<?php

declare(strict_types=1);

namespace Trama\Screen;

use Closure;

/**
 * An option of how something looks, by screen: what holds on every screen,
 * and what holds from each screen written up; the widest that applies wins.
 * Every option that takes from: Screen keeps it here, and is drawn with one
 * class for every screen, which the stylesheet of the panel applies from
 * that screen up.
 *
 * @internal
 *
 * @template T
 */
final readonly class ByScreen
{
    /**
     * @param  T  $base  what holds on every screen
     * @param  array<string, T>  $screens  what holds from each screen up, by its key
     */
    public function __construct(
        public mixed $base,
        public array $screens = [],
    ) {}

    /**
     * The same, with this value on every screen where none is said.
     *
     * @param  T  $value
     * @return self<T>
     */
    public function orElse(mixed $value): self
    {
        return $this->base === null ? $this->at($value, null) : $this;
    }

    /**
     * The option with this value from that screen up, or on every screen
     * with no screen.
     *
     * @param  T  $value
     * @return self<T>
     */
    public function at(mixed $value, ?Screen $from): self
    {
        return $from === null ? new self($value, $this->screens) : new self($this->base, [...$this->screens, $from->key() => $value]);
    }

    /**
     * The classes of the option: the class of what holds on every screen,
     * then the one of each screen, named "trama-{screen}-...", in the order
     * of the screens so the widest that applies wins. A value that draws no
     * class on every screen, such as the default, answers the empty text for
     * it; on a screen it always has one, to undo what a narrower one said.
     *
     * @param  Closure(T, bool): string  $classOf  the class of a value, "trama-...", and whether it is the one of a screen
     */
    public function classes(Closure $classOf): string
    {
        $classes = [$classOf($this->base, false)];

        // Most options say nothing of a screen: their class is the one of every screen.
        if ($this->screens === []) {
            return $classes[0];
        }

        foreach (Screen::cases() as $screen) {
            if (array_key_exists($screen->key(), $this->screens)) {
                $class = $classOf($this->screens[$screen->key()], true);
                $classes[] = $class === '' ? '' : 'trama-'.$screen->key().'-'.substr($class, strlen('trama-'));
            }
        }

        return implode(' ', array_filter($classes, static fn (string $class): bool => $class !== ''));
    }

    /**
     * What is written, in the order of the screens: under "base" what holds
     * on every screen, unless it is null, then under the key of each screen
     * what holds from it up. For an option drawn with a value of its own,
     * such as the columns of a grid, beside its class.
     *
     * @return array<string, T>
     */
    public function written(): array
    {
        $written = $this->base === null ? [] : ['base' => $this->base];

        foreach (Screen::cases() as $screen) {
            if (array_key_exists($screen->key(), $this->screens)) {
                $written[$screen->key()] = $this->screens[$screen->key()];
            }
        }

        return $written;
    }
}
