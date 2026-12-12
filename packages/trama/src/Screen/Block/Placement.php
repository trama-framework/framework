<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\ByScreen;
use Trama\Screen\Screen;

/**
 * Where an item of a grid stands: how many columns it takes and where it
 * begins, on every screen and from each screen written, as the classes
 * col-span-n and md:col-span-n of CSS do, or the whole row.
 *
 * @internal Written with span(), spanFull() and start() on the item.
 */
final readonly class Placement
{
    /** @var ByScreen<?int> the columns it takes; null on every screen is one */
    public ByScreen $spans;

    /** @var ByScreen<?int> the column it begins at; null on every screen is where it falls */
    public ByScreen $starts;

    /**
     * @param  ?ByScreen<?int>  $spans
     * @param  ?ByScreen<?int>  $starts
     * @param  bool  $full  whether it takes the whole row on every screen
     */
    public function __construct(
        ?ByScreen $spans = null,
        ?ByScreen $starts = null,
        public bool $full = false,
    ) {
        /** @var ByScreen<?int> $none */
        $none = new ByScreen(null);
        $this->spans = $spans ?? $none;
        $this->starts = $starts ?? $none;
    }

    public function withSpan(int $columns, ?Screen $from): self
    {
        return new self($this->spans->at($columns, $from), $this->starts, $this->full);
    }

    public function withStart(int $column, ?Screen $from): self
    {
        return new self($this->spans, $this->starts->at($column, $from), $this->full);
    }

    public function full(): self
    {
        return new self($this->spans, $this->starts, true);
    }
}
