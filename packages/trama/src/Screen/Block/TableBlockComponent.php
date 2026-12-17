<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use LogicException;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Criteria;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Session;
use Trama\Data\Source;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SourceOptions;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Part\TitleViewData;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\Table;

/**
 * The block that shows a table: it asks the source of the table for a page of
 * records and draws them.
 *
 * Its state is what it asked for: the class of the table, the page or the
 * cursor, the column it is sorted by and the direction, with the panel and
 * the page every block keeps. The records are read again each time it is
 * drawn, and never kept.
 *
 * A table may declare filters. Their values are part of that state too, the
 * blank included, and they reach the block only when the person applies or
 * clears them: nothing is asked of the source while a field changes.
 *
 * The page, the cursor, the sort and the filters are also in the address of the page, so
 * that a reload, the back button and a link land on the same page of the
 * list. They are read from it when the page opens and when the person goes
 * back or forward, and the browser is told to write them when the person
 * changes them here. Nothing of the state can be set by the browser directly:
 * every value arrives through a method below, which checks it. A value that
 * is not what it should be is left out, and the table goes on as if it had
 * not come. A cursor is the one value that cannot be checked here: when the
 * API refuses a cursor that came from the address, the table asks once more
 * without it.
 *
 * @internal
 */
final class TableBlockComponent extends BlockComponent
{
    use RunsActions;
    use ShowsATable;

    public const string NAME = 'trama-table-block';

    /** The event that tells the browser what the address of the page has to say for this table. */
    public const string ADDRESS_EVENT = 'trama-table-address';

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a table that loads apart, the route its page was drawn on
     * @param  ?array<array-key, mixed>  $query  for a table that loads apart, the query of the address its page opened with; it is checked as any address is
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  string  $layer  OVER on a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $addressPrefix = '', string $pageRoute = '', ?array $query = null, array $routeValues = [], string $reference = '', bool $waiting = false, string $layer = '', int $opener = -1): void
    {
        $this->addressPrefix = $addressPrefix;

        $this->enter($panelClass, $pageClass, $position, $pageRoute, $routeValues, $reference, $waiting, $layer, $opener);

        $this->show($this->address()->of($query ?? $this->queryOfThePage(), $addressPrefix));
    }

    /** The table block this component draws, asked of its page: the table, its title, where what it holds stands, its parent. */
    private function block(): TableBlock
    {
        $block = $this->blockOfThePage();

        if (! $block instanceof TableBlock) {
            throw new LogicException("The page [{$this->pageClass}] has no table at the place [{$this->position}] of its blocks any more.");
        }

        return $block;
    }

    /**
     * The person went back or forward in the browser: the table shows what
     * the address says now. It arrives under the plain names, and is checked
     * as it is when the page opens.
     */
    public function showFromAddress(mixed $address): void
    {
        $this->show($this->address()->of(is_array($address) ? $address : [], ''));

        // The fields of the page show what the address said.
        $this->filtersWereSet = true;
    }

    /** In the record, a table block is known by the table it shows. */
    protected function recordedAs(): string
    {
        return $this->block()->tableClass;
    }

    protected function draw(): View
    {
        return $this->drawTable();
    }

    protected function skeleton(array $params, string $loading): View
    {
        return $this->tableSkeleton($loading);
    }

    protected function tableShown(): Table
    {
        $tableClass = $this->block()->tableClass;

        if (! is_subclass_of($tableClass, Table::class)) {
            throw new LogicException("The table block was given [{$tableClass}], and it does not extend Table.");
        }

        return $this->make($tableClass);
    }

    /**
     * The page of records the source of the table answers, for whoever is
     * signed in. A cursor that came from the address and that the API
     * refuses is ignored, as any other value of the address: the list opens
     * on its first page.
     */
    protected function listed(Table $table, Criteria $criteria, ?Model $parent): ModelCollection
    {
        try {
            return $this->ask(
                // The context is built as the source is asked: the session is the one the block has by then.
                fn (?Session $session): ModelCollection => $this->source($table->source(), $session)->list($this->context($parent), $criteria),
            );
        } catch (ApiException $refused) {
            if (! $this->isARefusedCursorOfTheAddress($refused)) {
                throw $refused;
            }
        }

        $this->cursor = null;
        $this->cursorIsFromTheAddress = false;
        $this->page = 1;

        return $this->records($table);
    }

    /**
     * A block its middleware stopped asks nothing, and draws nothing either.
     *
     * @param  class-string  $sourceClass
     */
    protected function readOptions(SelectField $select, string $sourceClass): void
    {
        try {
            $this->ask(fn (?Session $session) => $this->make(SourceOptions::class)->read($select, $this->source($sourceClass, $session), $this->context(), $this->panelClass, $this->request()));
        } catch (BlockStopped) {
            // Nothing to read for a block that runs nothing.
        }
    }

    /** The record of parent(), read once in this request for every block of its reference. */
    protected function recordTheRowsAreOf(): ?Model
    {
        return $this->block()->parent === null ? null : $this->recordOf($this->block()->parent);
    }

    protected function panelShown(): string
    {
        if (! is_subclass_of($this->panelClass, Panel::class)) {
            throw new LogicException('A block was started without the panel it belongs to.');
        }

        return $this->panelClass;
    }

    protected function titleShown(): ?TitleViewData
    {
        return $this->block()->title?->viewData();
    }

    protected function alignmentShown(): string
    {
        return StyleClasses::verticalAlignment($this->block()->verticalAlignment);
    }

    /**
     * The browser writes it in the address of the page, so that a reload, the
     * back button and a link land on the same page of the list. A table of a
     * page opened over another writes nothing: the address is the one of the
     * page under it.
     */
    protected function writeTheAddress(array $query): void
    {
        if ($this->keepsTheAddress()) {
            $this->dispatch(self::ADDRESS_EVENT, query: $query);
        }
    }

    protected function keepsTheAddress(): bool
    {
        return $this->layer === '';
    }

    protected function idPrefix(): string
    {
        return $this->layer === '' ? '' : "{$this->layer}-";
    }

    protected function openerOfAPageOver(): int
    {
        return $this->layer === '' ? $this->position : $this->opener;
    }

    protected function rowActionsShown(Table $table): Closure
    {
        return $this->actionButtons(...);
    }

    protected function actionModalShown(): ?Htmlable
    {
        return $this->actionModal();
    }

    /** The actions its table answers for a row, checked. */
    protected function actionsFor(Model $record): array
    {
        $table = $this->tableShown();

        return $this->make(ActionContent::class)->of($table->rowActions(new ActionFactory, $this->contextOf($record, $this->recordTheRowsAreOf())), $this->actionPlace());
    }

    /** The row, read again from the source of the table, with the context of the table. */
    protected function recordToActOn(string $id, ?Session $session): Model
    {
        $table = $this->tableShown();

        return $this->source($table->source(), $session)->find($this->context($this->recordTheRowsAreOf()), $id, new Criteria);
    }

    protected function parentOfTheRecords(): ?Model
    {
        return $this->recordTheRowsAreOf();
    }

    protected function actionPlace(): string
    {
        return 'the rows of ['.$this->block()->tableClass.'], in rowActions(),';
    }

    /** It draws again with the answer of the action, and reads its rows again to do so. */
    protected function reloadsItselfAfterAnAction(): bool
    {
        return true;
    }

    /**
     * Whether the API refused the request because of a cursor that came from
     * the address. The cursor has to be one the address gave, never one the
     * API handed over: that one is a fault, and stays one. And the refusal
     * has to be about the request: a session that ended and a person who may
     * not see the list follow their own rules, and an API that failed or did
     * not answer has not refused anything.
     */
    private function isARefusedCursorOfTheAddress(ApiException $refused): bool
    {
        return $this->cursor !== null
            && $this->cursorIsFromTheAddress
            && ! $refused instanceof UnauthenticatedException
            && ! $refused instanceof ForbiddenException
            && $refused->status >= 400
            && $refused->status < 500;
    }
}
