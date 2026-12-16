<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use LogicException;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\ByScreen;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Size;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\VerticalAlignment;
use UnitEnum;

/**
 * A block that shows the pieces of one record, read-only. It only brings
 * the record: it reads it through a source, and asks it again each time it
 * is drawn. It draws no frame and arranges nothing: what its function
 * writes stands one under the other, and a section, a row and a stack give
 * it its structure. A section is the box, and has the columns; a display
 * has no grid.
 *
 * A display loads when it is seen, and draws its skeleton meanwhile by
 * calling its function with null for the record: the labels come out as they
 * will be, and each value is a grey bar of the size it will have. So its
 * function takes a record that may be null, and writes ?-> to read it. A
 * display that comes with its page (withPage()) never receives null.
 *
 * Its sections, rows and stacks nest at any depth: they hold pieces there,
 * and no block. It is still one block: one call for its record, one
 * skeleton, and it fails as a whole.
 */
final readonly class DisplayBlock extends Block
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasGap;
    use Named;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?Size> the space between what it holds; null is its own */
    public ByScreen $gap;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  Closure(DisplayFactory, ?Model): list<Piece>  $values
     * @param  ?class-string<Source<covariant Model>>  $sourceClass  the source of the record, or null until record() is written
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?Closure(EmptyStateFactory, DataContext<Model>): EmptyState  $emptyState  what it shows when its record is not there, or null to fail
     * @param  ?RecordReference  $reference  the reference of its record, shared with other blocks when written with the block factory
     * @param  ?UnitEnum  $name  its name on its page, or null for none
     */
    public function __construct(
        public Closure $values,
        public ?string $sourceClass = null,
        public ?string $id = null,
        public bool $comesWithPage = false,
        public ?Closure $emptyState = null,
        public ?RecordReference $reference = null,
        public ?UnitEnum $name = null,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
        /** @var ByScreen<?Size> $gap */
        $gap = new ByScreen(null);
        $this->gap = $gap;
    }

    /**
     * The record the display shows. Written with a reference of the block
     * factory, $block->record(SourceClass::class, $id), it is read once for
     * every block that uses that reference, and they load together. Written
     * with a source and an id, it is a reference of this display alone. The
     * function of the display receives the record as its second argument,
     * with the class its source answers.
     *
     * @param  RecordReference|class-string<Source<covariant Model>>  $source
     */
    public function record(RecordReference|string $source, ?string $id = null): self
    {
        if (is_string($source) && $id === null) {
            throw new LogicException("A display reads the record [{$source}] with no id. Write ->record(\$block->record({$source}::class, \$id)), or ->record({$source}::class, \$id).");
        }

        $reference = $source instanceof RecordReference ? $source : new RecordReference($source, (string) $id, shared: false);

        return clone ($this, ['sourceClass' => $reference->sourceClass, 'id' => $reference->id, 'reference' => $reference]);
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
        return clone ($this, ['emptyState' => $emptyState]);
    }
}
