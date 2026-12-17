<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Instantiator;
use Trama\Screen\Action\ActionButtons;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\ShowsATable;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Part\TitleViewData;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Table\Table;

/**
 * A table of a story of the gallery, shown as the table block of a page shows
 * it: the same state, the same sort, pages, sizes and filters, drawn the same
 * way. What differs is where the table comes from: a table case of the story,
 * built from what the case says, or a table block placed in a layout of the
 * story. Its sources ask no API, and it writes nothing in the address: the
 * address of the gallery names the story.
 *
 * @internal
 */
final class GalleryTable extends Component
{
    use ShowsATable;

    public const string NAME = 'trama-gallery-table';

    /** The story, as it is named in the address. */
    #[Locked]
    public string $story = '';

    /** The place of the case in the story, the first being 0. */
    #[Locked]
    public int $case = 0;

    /** For a table placed in a layout: its place among the blocks of the layout that draw something. Null for a table case. */
    #[Locked]
    public ?int $leaf = null;

    /**
     * The panel the gallery is opened in: a row that opens a page finds its address there.
     *
     * @var class-string<Panel>|''
     */
    #[Locked]
    public string $panelClass = '';

    private Instantiator $instantiator;

    private GalleryIndex $index;

    private GallerySources $sources;

    private Request $request;

    private ?StoryCase $storyCase = null;

    /** The table block of a layout this table is, once found: null for a table case, false until it is looked for. */
    private TableBlock|false|null $tableBlock = false;

    public function boot(Instantiator $instantiator, GalleryIndex $index, GallerySources $sources, Request $request): void
    {
        $this->request = $request;
        $this->instantiator = $instantiator;
        $this->index = $index;
        $this->sources = $sources;
    }

    /**
     * @param  string  $panelClass  the panel the gallery is opened in, or the empty text for a table shown outside one, whose rows open nothing
     */
    public function mount(string $story, int $case, ?int $leaf = null, string $panelClass = ''): void
    {
        $this->panelClass = is_subclass_of($panelClass, Panel::class) ? $panelClass : '';
        $this->story = $story;
        $this->case = $case;
        $this->leaf = $leaf;
        // What tells the fields of its filters and its size from the ones of the other tables of the story.
        $this->addressPrefix = $leaf === null ? "case-{$case}-" : "case-{$case}-{$leaf}-";

        // A case opens as its address would say: the values of its filters.
        $this->show(['page' => null, 'cursor' => null, 'sort' => null, 'dir' => null, 'filter' => $this->storyCase()->filterValues, 'size' => null]);
    }

    public function render(): View
    {
        // Its update goes to the address of Livewire: a link to a page in a cell is for the panel the gallery is in.
        $this->request->attributes->set(PanelRoutes::DRAWN_FOR, $this->panelClass);

        if ($this->storyCase()->skeleton) {
            return $this->tableSkeleton(GalleryStory::loading());
        }

        return $this->drawTable();
    }

    protected function tableShown(): Table
    {
        $block = $this->block();

        return $block === null ? new StoryTable($this->storyCase()) : $this->make($block->tableClass);
    }

    protected function listed(Table $table, Criteria $criteria, ?Model $parent): ModelCollection
    {
        /** @var ModelCollection<Model> */
        return ($table instanceof StoryTable ? $table->rows() : $this->sources->of($table->source()))->list($this->context($parent), $criteria);
    }

    protected function readOptions(SelectField $select, string $sourceClass): void
    {
        $this->sources->readOptions($select, $this->request);
    }

    protected function recordTheRowsAreOf(): ?Model
    {
        $parent = $this->block()?->parent;

        return $parent === null ? null : $this->sources->record($parent, $this->request);
    }

    protected function panelShown(): ?string
    {
        return is_subclass_of($this->panelClass, Panel::class) ? $this->panelClass : null;
    }

    protected function titleShown(): ?TitleViewData
    {
        return $this->block()?->title?->viewData();
    }

    protected function alignmentShown(): string
    {
        $block = $this->block();

        return $block === null ? '' : StyleClasses::verticalAlignment($block->verticalAlignment);
    }

    /** The address of the gallery names the story, and nothing of its tables. */
    protected function writeTheAddress(array $query): void {}

    protected function keepsTheAddress(): bool
    {
        return true;
    }

    protected function idPrefix(): string
    {
        return '';
    }

    /** A page opened from a table of the gallery has nothing under it to reload. */
    protected function openerOfAPageOver(): int
    {
        return -1;
    }

    /** The actions of a row, drawn as a table of a page draws them. In the gallery an action runs nothing. */
    protected function rowActionsShown(Table $table): ?Closure
    {
        $panelClass = $this->panelShown();

        if ($panelClass === null) {
            return null;
        }

        $place = 'rowActions() of ['.$table::class.']';

        return function (Model $row) use ($table, $panelClass, $place): ?Htmlable {
            $context = new DataContext(null, $row, $this->recordTheRowsAreOf());
            $actions = $this->make(ActionContent::class)->of($table->rowActions(new ActionFactory, $context), $place);

            return $actions === [] ? null : $this->make(ActionButtons::class)->of($actions, $context, $row->id, $panelClass, $place);
        };
    }

    protected function actionModalShown(): null
    {
        return null;
    }

    /**
     * An action pressed in the gallery runs nothing: its modal and what it
     * answers are cases of their own.
     *
     * @internal Called by Livewire.
     */
    public function startAction(): void {}

    protected function context(?Model $parentModel = null): DataContext
    {
        return $this->sources->context($parentModel);
    }

    protected function make(string $class): object
    {
        return $this->instantiator->make($class);
    }

    private function storyCase(): StoryCase
    {
        if ($this->storyCase !== null) {
            return $this->storyCase;
        }

        $class = $this->index->find($this->story) ?? throw new LogicException("The gallery has no story named [{$this->story}].");

        return $this->storyCase = $this->instantiator->make($class)->cases()[$this->case] ?? throw new LogicException("The story [{$this->story}] has no case at the place [{$this->case}].");
    }

    /** The table block of a layout this table is, or null for a table case. */
    private function block(): ?TableBlock
    {
        if ($this->tableBlock !== false) {
            return $this->tableBlock;
        }

        if ($this->leaf === null) {
            return $this->tableBlock = null;
        }

        $layout = ($this->storyCase()->build)();
        $block = $this->make(PageLayout::class)->leaves([$layout], GalleryStory::class)[$this->leaf] ?? null;

        if (! $block instanceof TableBlock) {
            throw new LogicException("The case [{$this->case}] of the story [{$this->story}] has no table at the place [{$this->leaf}].");
        }

        return $this->tableBlock = $block;
    }
}
