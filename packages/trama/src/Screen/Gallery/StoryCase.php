<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use Trama\Data\Api\ApiException;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\Confirmation;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\UsedAction;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\TextField;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\EmptyState;

/**
 * One state of a component in a story.
 *
 * What is drawn is what the closure builds, and the code shown under it is
 * read from that same closure, so the two cannot drift apart.
 *
 * @internal
 */
final readonly class StoryCase
{
    /**
     * @param  Closure(): (Field<object>|list<Column<object>>|list<Piece>|Block|ApiException|EmptyState|NextStep)|Closure(?GalleryCity): list<Piece>|Closure(ConfirmationFactory, FieldFactory): array{confirmation: ?Confirmation, fields: list<Field<object>>}|Closure(ActionFactory): list<UsedAction|LinkAction>|Closure(NextStepFactory): (OpenInModal|OpenInSlideOver)  $build
     * @param  list<array<string, mixed>>  $rows  for a table: its rows, each with an "id"
     * @param  ?EmptyState  $emptyState  for a table: what it shows with no rows, or null for what a table shows when it says nothing
     * @param  ?int  $pageSize  for a table: how many rows a page has, or null when the rows are not cut in pages
     * @param  bool  $byCursor  for a table cut in pages: whether the pages are found by cursor, and not by number
     * @param  bool  $controls  for a table cut in pages: whether the person moves between them, or sees the first one only
     * @param  ?Closure(): list<TextField|SelectField>  $filters  for a table: its filters, or null when it has none
     * @param  array<string, string>  $filterValues  for a table with filters: what its address would say when the case opens
     * @param  bool  $skeleton  for a table or a display: whether it is shown in its skeleton, as it loads
     * @param  list<int>  $sizes  for a table cut in pages: the sizes of a page the person may choose, or none
     * @param  bool  $labelsInside  for a table with filters: whether their labels stand inside the boxes
     * @param  bool  $waiting  for a display: whether its pictures are kept waiting for their file, to show their skeleton
     * @param  ?Closure(DataContext<Model>, NextStepFactory): (OpenInPage|OpenInModal|OpenInSlideOver|DoNothing)  $onRowClick  for a table: where a click on a row leads, or null for a table that does not say
     * @param  ?Closure(ActionFactory, DataContext<Model>): list<UsedAction|LinkAction>  $rowActions  for a table: the actions of each row, or null for none
     * @param  array<string, list<string>>  $errors  for a form: the messages under its fields, by the name of each, as an API wrote them
     */
    private function __construct(
        public string $name,
        public StoryCaseKind $kind,
        public Closure $build,
        public array $rows = [],
        public ?EmptyState $emptyState = null,
        public ?int $pageSize = null,
        public bool $byCursor = false,
        public bool $controls = true,
        public ?Closure $filters = null,
        public array $filterValues = [],
        public bool $skeleton = false,
        public array $sizes = [],
        public bool $labelsInside = false,
        public bool $waiting = false,
        public ?Closure $onRowClick = null,
        public array $errors = [],
        public ?Closure $rowActions = null,
    ) {}

    /**
     * @param  Closure(): Field<object>  $build
     */
    public static function field(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Field, $build);
    }

    /**
     * @param  Closure(): list<Column<object>>  $build  the columns of the table
     * @param  list<array<string, mixed>>  $rows
     * @param  ?int  $pageSize  how many rows a page has, or null to show every row
     * @param  bool  $byCursor  whether the pages are found by cursor: previous and next, with no numbers and no total
     * @param  bool  $controls  whether the person moves between the pages, or sees the first one only, with no way to another
     * @param  list<int>  $sizes  the sizes of a page the person may choose, $pageSize among them, or none
     * @param  ?EmptyState  $emptyState  what it shows with no rows, or null for what a table shows when it says nothing
     */
    public static function table(string $name, Closure $build, array $rows, ?int $pageSize = null, bool $byCursor = false, bool $controls = true, array $sizes = [], ?EmptyState $emptyState = null): self
    {
        return new self($name, StoryCaseKind::Table, $build, $rows, $emptyState, $pageSize, $byCursor, $controls, sizes: $sizes);
    }

    /**
     * A display: the values it shows, built by the closure with a display
     * factory, laid out, when it wants, in grids and sections.
     *
     * @param  Closure(): list<Piece>  $build
     */
    public static function display(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Display, $build);
    }

    /**
     * A table with filters. The code shown under it is the one of its filters.
     *
     * @param  Closure(): list<TextField|SelectField>  $filters
     * @param  Closure(): list<Column<object>>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $filterValues  what the address would say when the case opens: nothing, for a screen that only opened
     * @param  bool  $labelsInside  whether the labels of the filters stand inside their boxes
     * @param  ?EmptyState  $emptyState  what it shows with no rows, or null for what a table shows when it says nothing
     */
    public static function filteredTable(string $name, Closure $filters, Closure $columns, array $rows, array $filterValues = [], bool $labelsInside = false, ?EmptyState $emptyState = null): self
    {
        return new self($name, StoryCaseKind::Table, $columns, $rows, $emptyState, filters: $filters, filterValues: $filterValues, labelsInside: $labelsInside);
    }

    /**
     * A table whose rows open a page. The code shown under it is the one of
     * where a click on a row leads, as a table writes it.
     *
     * @param  Closure(DataContext<Model>, NextStepFactory): (OpenInPage|DoNothing)  $onRowClick
     * @param  Closure(): list<Column<object>>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    public static function tableThatOpens(string $name, Closure $onRowClick, Closure $columns, array $rows): self
    {
        return new self($name, StoryCaseKind::Table, $columns, $rows, onRowClick: $onRowClick);
    }

    /**
     * A table whose rows have actions, drawn at their end. In the gallery an
     * action runs nothing.
     *
     * @param  Closure(ActionFactory, DataContext<Model>): list<UsedAction|LinkAction>  $rowActions
     * @param  list<array<string, mixed>>  $rows
     */
    public static function tableWithActions(string $name, Closure $rowActions, Closure $columns, array $rows, ?Closure $onRowClick = null): self
    {
        return new self($name, StoryCaseKind::Table, $columns, $rows, onRowClick: $onRowClick, rowActions: $rowActions);
    }

    /**
     * The modal of an action, shown in its place, open: what the action asks,
     * its confirmation and its fields, with what was typed and the messages
     * under each field.
     *
     * @param  Closure(ConfirmationFactory, FieldFactory): array{confirmation: ?Confirmation, fields: list<Field<object>>}  $build
     * @param  string  $label  the label of the action: the button that runs it
     * @param  array<string, mixed>  $values  what was typed, by the name of each field
     * @param  array<string, list<string>>  $errors  the messages under each field, by its name
     */
    public static function actionModal(string $name, string $label, Closure $build, array $values = [], array $errors = []): self
    {
        return new self($name, StoryCaseKind::ActionModal, $build, rows: [['label' => $label, 'values' => $values]], errors: $errors);
    }

    /**
     * A block of actions of a page, for a city of the gallery.
     *
     * @param  Closure(ActionFactory): list<UsedAction|LinkAction>  $build
     */
    public static function actionsBlock(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::ActionsBlock, $build);
    }

    /**
     * A page opened over another, shown in its place, open: its title, its
     * head and its blocks.
     *
     * @param  Closure(NextStepFactory): (OpenInModal|OpenInSlideOver)  $build
     */
    public static function pageOver(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::PageOver, $build);
    }

    /**
     * Blocks placed by organisers, columns and sections, as a page places
     * them. The blocks inside are displays: the gallery draws them itself.
     *
     * @param  Closure(): Block  $build
     */
    public static function layout(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Layout, $build);
    }

    /**
     * The skeleton of a table that loads apart: its header, and grey rows as
     * many as a page of it has.
     *
     * @param  Closure(): list<Column<object>>  $columns
     */
    public static function tableSkeleton(string $name, Closure $columns, int $pageSize): self
    {
        return new self($name, StoryCaseKind::Table, $columns, pageSize: $pageSize, skeleton: true);
    }

    /**
     * A display whose pictures are kept waiting for their file: the script
     * of the panel never ends their wait here, so the skeleton each one
     * shows while it loads stays to be looked at.
     *
     * @param  Closure(): list<Piece>  $build
     */
    public static function displayWaiting(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Display, $build, waiting: true);
    }

    /**
     * The skeleton of a display that loads apart: its function is called
     * with no record, as a page calls it.
     *
     * @param  Closure(?GalleryCity): list<Piece>  $build  called with null, as a page calls a display that loads apart
     */
    public static function displaySkeleton(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Display, $build, skeleton: true);
    }

    /**
     * A block with nothing to show, and the empty state its page wrote for
     * it: what the block shows in its place.
     *
     * @param  Closure(): EmptyState  $build
     */
    public static function emptyBlock(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::EmptyBlock, $build);
    }

    /**
     * A block whose API failed with what the closure builds: what the block
     * shows in its place.
     *
     * @param  Closure(): ApiException  $build
     */
    public static function failedBlock(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::FailedBlock, $build);
    }

    /**
     * A form, as a page writes it: its fields, its record when it has one,
     * and its buttons. In the gallery a submit sends nothing.
     *
     * @param  Closure(): FormBlock  $build
     * @param  array<string, list<string>>  $errors  the messages under its fields, by the name of each, as an API wrote them
     */
    public static function form(string $name, Closure $build, array $errors = []): self
    {
        return new self($name, StoryCaseKind::Form, $build, errors: $errors);
    }

    /**
     * The skeleton of a form that loads apart: the form itself, every field
     * empty and disabled.
     *
     * @param  Closure(): FormBlock  $build
     */
    public static function formSkeleton(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Form, $build, skeleton: true);
    }

    /**
     * A notification: what a step says with notify(), or what a person is
     * told of a failure of a submit. It shows when the story opens, and
     * again with its button; the gallery keeps the ones that would leave by
     * themselves.
     *
     * @param  Closure(): (NextStep|ApiException)  $build
     */
    public static function notification(string $name, Closure $build): self
    {
        return new self($name, StoryCaseKind::Notification, $build);
    }
}
