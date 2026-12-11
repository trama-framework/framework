<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\VerticalAlignment;

/**
 * A block that shows the values of one record, read-only: each value a label
 * and a text the project wrote. The block reads its record through a source,
 * and asks it again each time it is drawn.
 *
 * A display loads when it is seen, and draws its skeleton meanwhile by
 * calling its function with null for the record: the labels come out as they
 * will be, and each value is a grey bar of the size it will have. So its
 * function takes a record that may be null, and writes ?-> to read it. A
 * display that comes with its page (withPage()) never receives null.
 *
 * Its function may lay its values out in columns and sections of the block
 * factory, nested at any depth: they hold values there, and no block. It is
 * still one block: one call for its record, one skeleton, and it fails as a
 * whole.
 */
final readonly class DisplayBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  Closure(DisplayFactory, ?Model): list<Value|ColumnsBlock|SectionBlock|Piece>  $values
     * @param  ?class-string<Source<Model>>  $sourceClass  the source of the record, or null until record() is written
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?Closure(EmptyStateFactory, DataContext<Model>): EmptyState  $emptyState  what it shows when its record is not there, or null to fail
     * @param  VerticalAlignment  $verticalAlignment  where what it holds stands in the height it has left
     */
    public function __construct(
        public Closure $values,
        public ?string $sourceClass = null,
        public ?string $id = null,
        public bool $comesWithPage = false,
        public VerticalAlignment $verticalAlignment = VerticalAlignment::Top,
        public ?Closure $emptyState = null,
    ) {}

    /**
     * The record the display shows: the one a source finds by its id. The
     * function of the display receives it as its second argument, with the
     * class that source answers. Until a page has a record of its own, every
     * display says which record it shows here.
     *
     * @param  class-string<Source<Model>>  $sourceClass
     */
    public function record(string $sourceClass, string $id): self
    {
        return new self($this->values, $sourceClass, $id, $this->comesWithPage, $this->verticalAlignment, $this->emptyState);
    }

    /**
     * What the display shows when its record is not there: when its source
     * answers that it does not find it. The function receives the factory of
     * an empty state, as the one of a table, and the context of the page, and
     * answers what to show: a title, and a description and an icon when it
     * wants. Without it, a record not found fails the block, with the message
     * of the API and "Try again".
     *
     * @param  Closure(EmptyStateFactory, DataContext<Model>): EmptyState  $emptyState
     */
    public function emptyState(Closure $emptyState): self
    {
        return new self($this->values, $this->sourceClass, $this->id, $this->comesWithPage, $this->verticalAlignment, $emptyState);
    }

    public function withPage(): static
    {
        return new self($this->values, $this->sourceClass, $this->id, true, $this->verticalAlignment, $this->emptyState);
    }

    /**
     * Where what it holds stands in the height it has left, when it is
     * taller than what it holds, as in columns that stretch(): at the top,
     * the default, in the middle or at the bottom. With no room left it shows
     * no difference, and it is not refused: the same container may stretch on
     * a wide screen and stack on a phone. An avatar inside follows it.
     */
    public function verticalAlignment(VerticalAlignment $alignment): self
    {
        return new self($this->values, $this->sourceClass, $this->id, $this->comesWithPage, $alignment, $this->emptyState);
    }
}
