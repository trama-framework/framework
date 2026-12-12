<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Screen;

/**
 * Where an item of a grid stands: how many columns it takes and where it
 * begins, from each screen written, or the whole row.
 *
 * @internal Written with span(), spanFull() and start() on the item.
 */
final readonly class Placement
{
    /**
     * @param  array<string, int>  $spans  the columns it takes, by the key of the screen they apply from ('' for every screen)
     * @param  array<string, int>  $starts  the column it begins at, by the key of the screen it applies from ('' for every screen)
     * @param  bool  $full  whether it takes the whole row on every screen
     */
    public function __construct(
        public array $spans = [],
        public array $starts = [],
        public bool $full = false,
    ) {}

    public function withSpan(int $columns, ?Screen $from): self
    {
        return new self([...$this->spans, $from?->key() ?? '' => $columns], $this->starts, $this->full);
    }

    public function withStart(int $column, ?Screen $from): self
    {
        return new self($this->spans, [...$this->starts, $from?->key() ?? '' => $column], $this->full);
    }

    public function full(): self
    {
        return new self($this->spans, $this->starts, true);
    }
}
