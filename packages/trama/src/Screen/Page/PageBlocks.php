<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;
use Trama\Instantiator;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Block\ActionsBlock;
use Trama\Screen\Block\ActionsBlockComponent;
use Trama\Screen\Block\BlockComponent;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\DisplayBlockComponent;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Block\FormBlockComponent;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Form\FormContent;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableConfigs;
use Trama\Screen\Table\TableFilters;

/**
 * What the blocks of a page are drawn with: the organisers as the view
 * places them, and each block that draws something as its component and what
 * it starts with. The one drawing of the blocks of a page, for a page the
 * address opened and for a page opened over it.
 *
 * @internal
 */
final readonly class PageBlocks
{
    public function __construct(
        private Instantiator $instantiator,
        private TableAddress $address,
        private TableFilters $filters,
        private TableConfigs $configs,
        private PageLayout $layout,
        private PieceRenderer $pieces,
        private FormContent $forms,
        private ActionContent $actions,
    ) {}

    /**
     * The blocks as the view places them. A layout that makes no sense, and
     * a block that makes none, are refused here, before any block is drawn.
     *
     * @param  array<array-key, mixed>  $placed  what blocks() of the page answered
     * @param  list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>  $leaves  its blocks that draw something, as the layout read them
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  array<string, string>  $routeValues  the values of the address of the page, by their names
     * @param  string  $drawnOn  the route the page is drawn on, as the router writes it
     * @param  array<array-key, mixed>  $query  the query of the address, for a table that reads it; nothing on a page opened over another
     * @param  string  $layer  BlockComponent::OVER on a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it
     * @return list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>
     */
    public function of(array $placed, array $leaves, string $panelClass, string $pageClass, array $routeValues, string $drawnOn, array $query, string $layer = '', int $opener = -1): array
    {
        // Each table keeps its page and its sort in the address under names of its own: plain for the first, after its name for the others.
        $tables = array_values(array_filter($leaves, static fn (object $block): bool => $block instanceof TableBlock));
        $prefixes = $this->address->prefixes($pageClass, array_map(static fn (TableBlock $block): string => $block->tableClass, $tables));

        $drawn = [];

        foreach ($leaves as $position => $block) {
            $drawn[] = $this->blockViewData($panelClass, $pageClass, $block, $position, $block instanceof TableBlock ? array_shift($prefixes) ?? '' : '', $routeValues, $drawnOn, $query, $layer, $opener);
        }

        return $this->placed($placed, $drawn);
    }

    /** Whether a block loads in a request of its own: every block that does not come with its page, but a form or a block of actions with no record, which has nothing to wait for. */
    public static function loadsApart(TableBlock|DisplayBlock|FormBlock|ActionsBlock $block): bool
    {
        return $block instanceof FormBlock || $block instanceof ActionsBlock ? $block->loadsApart() : ! $block->comesWithPage;
    }

    /**
     * The blocks as the view places them: each organiser with what it holds,
     * and each block that draws something taken, in order, from those drawn.
     *
     * @param  array<array-key, mixed>  $placed  checked already, by the layout of the page
     * @param  list<BlockViewData>  $drawn  one a block that draws something, depth first; taken as they are placed
     * @return list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>
     */
    private function placed(array $placed, array &$drawn): array
    {
        $blocks = [];

        foreach ($placed as $block) {
            $blocks[] = $this->layout->organiser($block, function (array $items) use (&$drawn): array {
                return $this->placed($items, $drawn);
            }) ?? match (true) {
                $block instanceof Piece, $block instanceof PieceBlock => $this->pieces->render($block),
                default => array_shift($drawn) ?? throw new LogicException('A page placed more blocks than it drew.'),
            };
        }

        return $blocks;
    }

    /**
     * What draws one block of the page: its component, and what it starts
     * with. A block that loads when it is seen, which is every block that
     * does not come with its page, also starts with the route its page is
     * drawn on and, a table, with the query of its address: it is mounted in
     * a request of its own, where neither is there, and Livewire keeps them
     * signed in its skeleton.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  array<string, string>  $routeValues
     * @param  array<array-key, mixed>  $query
     */
    private function blockViewData(string $panelClass, string $pageClass, TableBlock|DisplayBlock|FormBlock|ActionsBlock $block, int $position, string $addressPrefix, array $routeValues, string $drawnOn, array $query, string $layer, int $opener): BlockViewData
    {
        $reference = $block instanceof TableBlock ? $block->parent : $block->reference;

        // A block loads when it is seen, unless it comes with its page. A block of a shared reference is mounted with
        // the page, as its skeleton, and waits for the first block of its reference to be seen: then all of them
        // load together, in one request, and the record is read once.
        $apart = match (true) {
            ! self::loadsApart($block) => [],
            $reference !== null && $reference->shared => ['reference' => $reference->key(), 'waiting' => true, 'pageRoute' => $drawnOn],
            default => ['lazy' => true, 'pageRoute' => $drawnOn],
        };
        $apart = [
            ...$apart,
            ...($routeValues === [] ? [] : ['routeValues' => $routeValues]),
            // A block of a page opened over another, and the block under it that opened that page.
            ...($layer === '' ? [] : ['layer' => $layer, 'opener' => $opener, 'pageRoute' => $drawnOn]),
        ];
        $key = ($layer === '' ? '' : "{$layer}-")."block-{$position}";

        if ($block instanceof FormBlock) {
            // A form with no field, or with no submit, is refused here, before any block is drawn.
            $this->forms->fields($block, $pageClass);
            $this->forms->actions($block, $pageClass);

            return new BlockViewData(FormBlockComponent::NAME, ['panelClass' => $panelClass, 'pageClass' => $pageClass, 'position' => $position, ...$apart], $key);
        }

        if ($block instanceof ActionsBlock) {
            // A block with no record holds links only: an action there is refused here, before any block is drawn.
            if ($block->reference === null) {
                $this->actions->linksOnly($block->answered(), "the block of actions of the page [{$pageClass}]");
            }

            return new BlockViewData(ActionsBlockComponent::NAME, ['panelClass' => $panelClass, 'pageClass' => $pageClass, 'position' => $position, ...$apart], $key);
        }

        if ($block instanceof DisplayBlock) {
            // Refused here, before any block is drawn: a page has no record of its own to show yet.
            if ($block->sourceClass === null) {
                throw DisplayBlockComponent::hasNoRecord($pageClass);
            }

            if (! $block->comesWithPage) {
                DisplayBlockComponent::checkItTakesNoRecord($block, $pageClass);
            }

            return new BlockViewData(DisplayBlockComponent::NAME, ['panelClass' => $panelClass, 'pageClass' => $pageClass, 'position' => $position, ...$apart], $key);
        }

        // A table whose filters are not a text or a select, or whose choices make no sense, is refused here,
        // before any block is drawn. Nothing is asked of an API for it.
        $table = $this->instantiator->make($block->tableClass);
        $this->configs->of($table);
        $this->filters->of($table);

        return new BlockViewData(
            component: TableBlockComponent::NAME,
            parameters: [
                'panelClass' => $panelClass,
                'pageClass' => $pageClass,
                'position' => $position,
                'addressPrefix' => $addressPrefix,
                ...($block->comesWithPage ? $apart : [...$apart, 'query' => $query]),
            ],
            key: $key,
        );
    }
}
