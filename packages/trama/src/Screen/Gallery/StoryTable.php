<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/**
 * The table of a case of a story, as a project writes a table: its columns,
 * its filters and its choices are the ones the case says, and its rows come
 * from a source, the rows of the case.
 *
 * @internal
 */
final class StoryTable extends Table
{
    public function __construct(private readonly StoryCase $case) {}

    public function source(): string
    {
        return GalleryRows::class;
    }

    /** The rows of the case, as the source of the table answers them. */
    public function rows(): GalleryRows
    {
        return new GalleryRows($this->case->rows, cut: $this->case->pageSize !== null, byCursor: $this->case->byCursor);
    }

    public function columns(ColumnFactory $column): array
    {
        /** @var list<Column<object>> */
        return ($this->case->build)();
    }

    public function filters(FieldFactory $field): array
    {
        /** @var list<Field<object>> */
        return $this->case->filters === null ? [] : ($this->case->filters)();
    }

    public function config(TableConfig $config): TableConfig
    {
        if ($this->case->pageSize !== null) {
            $config->request->pageSize($this->case->pageSize);
        }

        if ($this->case->sizes !== []) {
            $config->pagination->sizes($this->case->sizes);
        }

        if (! $this->case->controls) {
            $config->pagination->withoutControls();
        }

        if ($this->case->labelsInside) {
            $config->filters->labelsInside();
        }

        return $config;
    }

    /** @param  DataContext<Model>  $context */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage|OpenInModal|OpenInSlideOver|DoNothing
    {
        return $this->case->onRowClick === null ? parent::onRowClick($context, $nextStep) : ($this->case->onRowClick)($context, $nextStep);
    }

    public function rowActions(ActionFactory $action, DataContext $context): array
    {
        return $this->case->rowActions === null ? [] : ($this->case->rowActions)($action, $context);
    }

    /** @param  DataContext<Model>  $context */
    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $this->case->emptyState ?? parent::emptyState($emptyState, $context);
    }
}
