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
use Trama\Screen\Display\DisplayValue;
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
     * A grid as the view of the blocks draws it: its columns from each screen,
     * and each item in its cell, with how many columns it takes and where it
     * begins on each screen. A span or a start written with no screen applies
     * where the grid first has columns.
     *
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>  $contents  what each item draws, in the order of the items
     */
    public function drawnGrid(GridBlock $grid, array $contents): GridViewData
    {
        $columns = $grid->resolvedColumns();
        $first = array_key_exists('', $columns) ? '' : self::narrowest(array_keys($columns));

        $classes = ['trama-grid'];
        $style = [];

        foreach ($columns as $screen => $count) {
            $key = $screen === '' ? 'base' : $screen;
            $classes[] = 'trama-grid-'.$key;
            $style[] = "--trama-grid-{$key}: {$count}";
        }

        if ($grid->stretches) {
            $classes[] = 'trama-grid-stretch';
        }

        $alignment = StyleClasses::verticalAlignment($grid->verticalAlignment);

        if ($alignment !== '') {
            $classes[] = $alignment;
        }

        $items = [];

        foreach ($grid->items as $position => $item) {
            $placement = self::placementOf($item);
            [$itemClasses, $itemStyle] = [['trama-grid-item'], []];

            foreach (['span' => $placement->spans, 'start' => $placement->starts] as $kind => $byScreen) {
                foreach ($byScreen as $screen => $value) {
                    $at = $screen === '' ? $first : $screen;
                    $key = $at === '' ? 'base' : $at;
                    $itemClasses[] = "trama-{$kind}-{$key}";
                    $itemStyle[] = "--trama-{$kind}-{$key}: {$value}";
                }
            }

            if ($placement->full) {
                $itemClasses[] = 'trama-grid-full';
            }

            $items[] = new GridItemViewData(implode(' ', $itemClasses), implode('; ', $itemStyle), $contents[$position] ?? throw new LogicException('A grid drew fewer items than it holds.'));
        }

        return new GridViewData(implode(' ', $classes), implode('; ', $style), $items);
    }

    /** Where an item stands in its grid: what it wrote, or one column where it falls, for an item of a project that says nothing. */
    private static function placementOf(mixed $item): Placement
    {
        $placement = is_object($item) && method_exists($item, 'placement') ? $item->placement() : null;

        return $placement instanceof Placement ? $placement : new Placement;
    }

    /**
     * The narrowest of the screens a grid has columns from.
     *
     * @param  list<string>  $keys
     */
    private static function narrowest(array $keys): string
    {
        $order = array_map(static fn (Screen $screen): string => $screen->key(), Screen::cases());

        usort($keys, static fn (string $a, string $b): int => array_search($a, $order, true) <=> array_search($b, $order, true));

        return $keys[0] ?? Screen::Medium->key();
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
                }

                $this->collect($block->items, $pageClass, $withPage || $block->comesWithPage, $leaves);

                continue;
            }

            if ($block instanceof SectionBlock) {
                if ($block->blocks === []) {
                    throw new LogicException("The page [{$pageClass}] has the section [{$block->title}] with no block. A section groups at least one block: \$block->section('{$block->title}', [\$block->table(...)]).");
                }

                $this->collect($block->blocks, $pageClass, $withPage || $block->comesWithPage, $leaves);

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

            if ($block instanceof DisplayValue) {
                throw new LogicException("The page [{$pageClass}] has the value [{$block->label}] outside a display. A value is of a display, inside its function: \$block->display(fn (DisplayFactory \$display, ?Model \$record): array => [\$display->value('{$block->label}', ...)]).");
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

        foreach ($grid->columns as $count) {
            if ($count < 1) {
                throw new LogicException("The page [{$pageClass}] has a grid of {$count} columns. A grid has at least one column: ->columns(3, from: Screen::Medium).");
            }
        }

        $most = max([1, ...array_values($grid->resolvedColumns())]);

        foreach ($grid->items as $item) {
            $placement = self::placementOf($item);

            foreach ($placement->spans as $span) {
                if ($span < 1 || $span > $most) {
                    throw new LogicException("The page [{$pageClass}] has a {$what} of a grid that takes {$span} columns, and the grid has at most {$most}. A {$what} takes from 1 column to the most the grid has: write ->span({$most}) or fewer, or give the grid more columns.");
                }
            }

            foreach ($placement->starts as $start) {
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
