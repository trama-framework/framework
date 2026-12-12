<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * A list on a page, of texts written by the project: numbered when its order
 * matters, as steps, or with bullets when it does not. One piece, with that
 * choice. Each item is escaped as any text.
 */
final readonly class ListBlock extends PieceBlock
{
    /**
     * @internal A project builds a piece with the block factory.
     *
     * @param  list<string>  $items  at least one
     */
    public function __construct(
        public array $items,
        public bool $ordered = false,
    ) {}

    /** The items are numbered, in the order they are written: for steps. By default they have bullets. */
    public function ordered(): self
    {
        return clone ($this, ['ordered' => true]);
    }
}
