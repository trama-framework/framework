<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\Placement;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\ByScreen;
use Trama\Screen\Piece\ContainerPiece;
use Trama\Screen\Piece\NewLinePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Service\StyleClasses;

/**
 * Reads the blocks a page placed: the organisers, which place other blocks,
 * and the blocks that draw something, a table or a display.
 *
 * The blocks that draw something are counted depth first, in the order they
 * are written, organisers or not. So the place of a block, and the names a
 * table keeps in the address, stay the same when a block is wrapped in a
 * section or in a grid. A block loads when it is seen, unless it comes
 * with its page: it says so, or an organiser around it does. A value of a
 * display placed among the blocks is refused: it belongs inside a display.
 *
 * @internal
 */
final readonly class PageLayout
{
    /**
     * The blocks that draw something, depth first, each as it loads: with
     * its page, when it says so or an organiser around it does.
     *
     * @param  array<array-key, mixed>  $placed  what blocks() of the page answered
     * @return list<TableBlock|DisplayBlock>
     */
    public function leaves(array $placed, string $pageClass): array
    {
        $leaves = [];

        $this->collect($placed, $pageClass, false, $leaves);

        return $leaves;
    }

    /**
     * A grid as the view of the blocks draws it, as CSS draws a grid: its
     * columns on every screen and from each screen written, and each item in
     * its cell, with how many columns it takes and where it begins on every
     * screen and from each screen written.
     *
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>  $contents  what each item draws, in the order of the items
     */
    public function drawnGrid(GridBlock $grid, array $contents): GridViewData
    {
        [$classes, $style] = self::byScreen('grid', $grid->resolvedColumns());
        $classes = ['trama-grid', ...$classes];

        if ($grid->stretches) {
            $classes[] = 'trama-grid-stretch';
        }

        foreach ([StyleClasses::horizontalAlignment($grid->horizontalAlignment), StyleClasses::verticalAlignment($grid->verticalAlignment)] as $alignment) {
            if ($alignment !== '') {
                $classes[] = $alignment;
            }
        }

        $items = [];

        foreach ($grid->items as $position => $item) {
            $placement = self::placementOf($item);
            [$spanClasses, $spanStyle] = self::byScreen('span', $placement->spans);
            [$startClasses, $startStyle] = self::byScreen('start', $placement->starts);
            $itemClasses = ['trama-grid-item', ...$spanClasses, ...$startClasses];

            if ($placement->full) {
                $itemClasses[] = 'trama-grid-full';
            }

            $items[] = new GridItemViewData(implode(' ', $itemClasses), implode('; ', [...$spanStyle, ...$startStyle]), $contents[$position] ?? throw new LogicException('A grid drew fewer items than it holds.'));
        }

        return new GridViewData(implode(' ', $classes), implode('; ', $style), $items);
    }

    /**
     * The classes and the style of a number by screen: "trama-{kind}-{screen}"
     * and "--trama-{kind}-{screen}: n", "base" for every screen.
     *
     * @param  ByScreen<?int>  $byScreen
     * @return array{list<string>, list<string>}
     */
    private static function byScreen(string $kind, ByScreen $byScreen): array
    {
        [$classes, $style] = [[], []];

        foreach ($byScreen->written() as $key => $value) {
            $classes[] = "trama-{$kind}-{$key}";
            $style[] = "--trama-{$kind}-{$key}: {$value}";
        }

        return [$classes, $style];
    }

    /** Where an item stands in its grid: what it wrote, or one column where it falls, for an item of a project that says nothing. */
    private static function placementOf(mixed $item): Placement
    {
        $placement = is_object($item) && method_exists($item, 'placement') ? $item->placement() : null;

        return $placement instanceof Placement ? $placement : new Placement;
    }

    /**
     * @param  array<array-key, mixed>  $blocks
     * @param  list<TableBlock|DisplayBlock>  $leaves
     */
    private function collect(array $blocks, string $pageClass, bool $withPage, array &$leaves): void
    {
        foreach ($blocks as $block) {
            if ($block instanceof TableBlock || $block instanceof DisplayBlock) {
                $leaves[] = $withPage ? $block->withPage() : $block;

                continue;
            }

            if ($block instanceof GridBlock) {
                $this->checkGrid($block, $pageClass);
                $this->collect($block->items, $pageClass, $withPage || $block->comesWithPage, $leaves);

                continue;
            }

            if ($block instanceof ContainerPiece) {
                if ($block->items === []) {
                    throw new LogicException("The page [{$pageClass}] has a {$block->name()} with nothing in it. A {$block->name()} holds at least one block or piece: \$block->{$block->name()}([\$block->display(...), \$block->display(...)]).");
                }

                foreach ($block->items as $item) {
                    if ($item instanceof NewLinePiece) {
                        throw ContainerPiece::holdsANewLine();
                    }

                    // A label names pieces: a block has a title of its own, or a section around it.
                    if ($block->labelPart() !== null && ! $item instanceof Piece) {
                        throw new LogicException("The page [{$pageClass}] has a {$block->name()} with a label that holds a block. A label names pieces: give the {$block->name()} no label, or put the blocks in a section with a title, \$block->section([...])->title('...').");
                    }
                }

                $this->collect($block->items, $pageClass, $withPage || $block->comesWithPage, $leaves);

                continue;
            }

            if ($block instanceof SectionBlock) {
                if ($block->items === []) {
                    throw new LogicException("The page [{$pageClass}] has a section with nothing in it. A section groups at least one block: \$block->section([\$block->table(...)]).");
                }

                $this->collect($block->items, $pageClass, $withPage || $block->comesWithPage, $leaves);

                continue;
            }

            // A piece is drawn with the page: there is nothing to load or to count. A page stacks what it holds.
            if ($block instanceof NewLinePiece) {
                throw new LogicException("The page [{$pageClass}] has newLine(), which breaks a line of pieces. A page stacks its blocks, one under the other: there is no line to break. For a line across, write \$block->separator().");
            }

            if ($block instanceof Piece) {
                continue;
            }

            if ($block instanceof PieceBlock) {
                $this->checkPiece($block, $pageClass);

                continue;
            }

            throw self::cannotDraw($pageClass, $block);
        }
    }

    /** A list with no item says nothing: it is refused, naming the page. */
    private function checkPiece(PieceBlock $piece, string $pageClass): void
    {
        if ($piece instanceof ListBlock && $piece->items === []) {
            throw new LogicException("The page [{$pageClass}] has a list with no item. A list has at least one: \$block->list(['...']).");
        }
    }

    /**
     * Refuses a grid with nothing in it, columns under 1, and an item that
     * takes more columns, or begins further, than the grid ever has. A grid
     * holds blocks on a page and values inside a display: $what names them
     * in the message.
     */
    public function checkGrid(GridBlock $grid, string $pageClass, string $what = 'block'): void
    {
        if ($grid->items === []) {
            throw new LogicException("The page [{$pageClass}] has a grid with no {$what}. A grid places at least one {$what}.");
        }

        $columns = array_values($grid->resolvedColumns()->written());

        foreach ($columns as $count) {
            if ($count < 1) {
                throw new LogicException("The page [{$pageClass}] has a grid of {$count} columns. A grid has at least one column: ->columns(3, from: Screen::Medium).");
            }
        }

        $most = max([1, ...$columns]);

        foreach ($grid->items as $item) {
            $placement = self::placementOf($item);

            foreach ($placement->spans->written() as $span) {
                if ($span < 1 || $span > $most) {
                    throw new LogicException("The page [{$pageClass}] has a {$what} of a grid that takes {$span} columns, and the grid has at most {$most}. A {$what} takes from 1 column to the most the grid has: write ->span({$most}) or fewer, or give the grid more columns.");
                }
            }

            foreach ($placement->starts->written() as $start) {
                if ($start < 1 || $start > $most) {
                    throw new LogicException("The page [{$pageClass}] has a {$what} of a grid that begins at the column {$start}, and the grid has at most {$most}. A {$what} begins at a column from 1 to the most the grid has.");
                }
            }
        }
    }

    /** The page placed something that is not a block of Trama. */
    public static function cannotDraw(string $pageClass, mixed $block): LogicException
    {
        return new LogicException("The page [{$pageClass}] has a block Trama cannot draw, a [".get_debug_type($block).']. A page builds its blocks with the block factory.');
    }
}
