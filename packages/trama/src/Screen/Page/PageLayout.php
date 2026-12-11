<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use LogicException;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\ColumnsBlock;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Display\DisplayValue;
use Trama\Screen\Piece\NewLinePiece;
use Trama\Screen\Piece\Piece;

/**
 * Reads the blocks a page placed: the organisers, which place other blocks,
 * and the blocks that draw something, a table or a display.
 *
 * The blocks that draw something are counted depth first, in the order they
 * are written, organisers or not. So the place of a block, and the names a
 * table keeps in the address, stay the same when a block is wrapped in a
 * section or in columns. A block loads when it is seen, unless it comes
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
     * The grid template of columns: the proportion of each, or equal ones.
     * A column never grows past its share for what it holds.
     */
    public function template(ColumnsBlock $columns): string
    {
        $widths = $columns->widths === [] ? array_fill(0, count($columns->blocks), 1) : $columns->widths;

        return implode(' ', array_map(static fn (int|float $width): string => 'minmax(0, '.rtrim(rtrim(number_format($width, 4, '.', ''), '0'), '.').'fr)', $widths));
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

            if ($block instanceof ColumnsBlock) {
                $this->checkColumns($block, $pageClass);
                $this->collect($block->blocks, $pageClass, $withPage || $block->comesWithPage, $leaves);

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
     * Refuses columns with nothing in them, and widths that do not match
     * what they hold. Columns hold blocks on a page, and values inside a
     * display: $what names them in the message.
     */
    public function checkColumns(ColumnsBlock $columns, string $pageClass, string $what = 'block'): void
    {
        if ($columns->blocks === []) {
            throw new LogicException("The page [{$pageClass}] has columns with no {$what}. Columns place at least one {$what}, one a column.");
        }

        if ($columns->widths === []) {
            return;
        }

        if (count($columns->widths) !== count($columns->blocks)) {
            throw new LogicException("The page [{$pageClass}] has columns of ".count($columns->blocks)." {$what}s with ".count($columns->widths)." widths. widths() gives one proportion a {$what}, in their order: widths([2, 1]) for two {$what}s.");
        }

        foreach ($columns->widths as $width) {
            $this->checkWidth($width, $pageClass);
        }
    }

    /** A width is written by a project: what it gave is checked, whatever its docblock said. */
    private function checkWidth(mixed $width, string $pageClass): void
    {
        if ((is_int($width) || is_float($width)) && $width >= 1) {
            return;
        }

        $written = is_scalar($width) ? var_export($width, true) : get_debug_type($width);

        throw new LogicException("The page [{$pageClass}] has columns with the width [{$written}]. A width is a proportion of 1 or more: widths([2, 1]) makes the first column twice as wide as the second.");
    }

    /** The page placed something that is not a block of Trama. */
    public static function cannotDraw(string $pageClass, mixed $block): LogicException
    {
        return new LogicException("The page [{$pageClass}] has a block Trama cannot draw, a [".get_debug_type($block).']. A page builds its blocks with the block factory.');
    }
}
